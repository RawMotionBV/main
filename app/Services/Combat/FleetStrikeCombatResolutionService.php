<?php

namespace App\Services\Combat;

use App\Enums\FleetStrikeCombatOutcome;
use App\Enums\FleetStrikeStatus;
use App\Enums\ShipStatus;
use App\Models\FleetStrike;
use App\Models\GameRound;
use App\Models\RoundPlanetAssignment;
use App\Models\Ship;
use App\Models\User;
use App\Services\Balance\GameBalanceService;
use App\Services\Balance\LootFormulaService;
use App\Services\Defense\DefenseBattleContext;
use App\Services\Defense\DefenseBattleParticipationService;
use App\Services\War\BattleResolutionService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class FleetStrikeCombatResolutionService
{
    public function __construct(
        private FleetStrikeCombatCalculator $calculator,
        private BattleResolutionService $battleResolution,
        private FleetStrikeQueueService $strikeQueue,
        private FleetSupportCombatIntegrationService $supportIntegration,
        private LootFormulaService $lootFormulas,
        private GameBalanceService $gameBalance,
        private DefenseBattleParticipationService $defenseParticipation,
    ) {}

    public function resolveByStrikeId(int $fleetStrikeId): ?FleetStrike
    {
        $strike = FleetStrike::query()->find($fleetStrikeId);
        if ($strike === null) {
            return null;
        }

        return $this->resolve($strike);
    }

    public function resolve(FleetStrike $strike): ?FleetStrike
    {
        $survivorCount = 0;

        $locked = DB::transaction(function () use ($strike, &$survivorCount): FleetStrike {
            /** @var FleetStrike $locked */
            $locked = FleetStrike::query()->whereKey($strike->id)->lockForUpdate()->firstOrFail();

            if ($locked->combat_resolved_at !== null) {
                return $locked;
            }

            if (! in_array($locked->status, [
                FleetStrikeStatus::EngagementReady,
                FleetStrikeStatus::Arrived,
                FleetStrikeStatus::Resolving,
            ], true)) {
                return $locked;
            }

            $locked->update(['status' => FleetStrikeStatus::Resolving]);

            $attacker = User::query()->findOrFail($locked->user_id);
            $defender = User::query()->findOrFail($locked->target_user_id);
            $round = GameRound::query()->findOrFail($locked->game_round_id);

            $attackerShips = Ship::query()
                ->whereIn('id', $locked->ship_ids ?? [])
                ->where('status', ShipStatus::Deployed)
                ->orderBy('id')
                ->get();

            if ($attackerShips->isEmpty()) {
                $locked->update([
                    'status' => FleetStrikeStatus::Failed,
                    'combat_outcome' => FleetStrikeCombatOutcome::Loss->value,
                    'combat_resolved_at' => now(),
                    'result_payload' => ['error' => 'no_deployed_ships'],
                ]);

                return $locked->fresh();
            }

            $defenderShips = Ship::query()
                ->where('user_id', $defender->id)
                ->where('planet_id', $locked->target_planet_id)
                ->whereIn('status', [ShipStatus::Idle, ShipStatus::Active])
                ->orderBy('id')
                ->get();

            $reinforcementMerge = $this->supportIntegration->mergeReinforcements($locked, $defender, $defenderShips);
            $defenderShips = $reinforcementMerge['defender_ships'];

            $defenderAssignment = RoundPlanetAssignment::query()
                ->where('user_id', $defender->id)
                ->where('planet_id', $locked->target_planet_id)
                ->where('game_round_id', $locked->game_round_id)
                ->first();

            $defenseContext = $defenderAssignment !== null
                ? $this->defenseParticipation->load($defenderAssignment)
                : DefenseBattleContext::empty();

            $balanceSnapshot = $this->gameBalance->combatSnapshot();

            $computed = $this->calculator->compute(
                $attacker,
                $defender,
                $attackerShips,
                $defenderShips,
                $balanceSnapshot,
                $defenseContext->defensePowerBonus,
            );

            $laserRetaliation = $this->defenseParticipation->laserRetaliation(
                $defenseContext,
                $computed['outcome'],
                $computed['attacker_power'],
                $balanceSnapshot,
            );

            $defenderLossFraction = $computed['defender_loss_fraction'] * (1 - $defenseContext->defenderLossReduction);

            $attackerLossFraction = min(
                1.0,
                $computed['attacker_loss_fraction'] + $laserRetaliation['extra_attacker_loss_fraction'],
            );

            $attackerLosses = $this->applyShipLosses($attackerShips, $attackerLossFraction);
            $defenderLosses = $this->applyShipLosses($defenderShips, $defenderLossFraction);

            $incomingPlanetDamage = (int) $computed['planet_damage'];
            $loot = [];
            $defenseMitigationReport = [];
            $layerWearReport = ['layer_changes' => []];
            $defenseLayersPayload = [
                'power_bonus' => $defenseContext->defensePowerBonus,
                'laser_defense_power' => $defenseContext->laserDefensePower,
                'loss_reduction' => $defenseContext->defenderLossReduction,
                'mitigation' => [],
                'laser_retaliation' => $laserRetaliation['report'],
                'wear' => $layerWearReport,
                'summary_lines' => [],
            ];

            if ($defenderAssignment !== null) {
                $rawLoot = [];
                if ($computed['loot_allowed']) {
                    $rawLoot = $this->lootFormulas->computeFleetStrikeLootAmounts($defender, $round, $balanceSnapshot);
                }

                $aftermath = $this->defenseParticipation->resolveAftermath(
                    $defenderAssignment,
                    $defenseContext,
                    $incomingPlanetDamage,
                    $rawLoot,
                    $computed['outcome'],
                    $balanceSnapshot,
                    $laserRetaliation['report'],
                );

                $computed['planet_damage'] = $aftermath['planet_damage'];
                $defenseLayersPayload = $aftermath['defense_layers'];
                $defenseMitigationReport = $defenseLayersPayload['mitigation'] ?? [];
                $layerWearReport = $defenseLayersPayload['wear'] ?? ['layer_changes' => []];

                if ($computed['loot_allowed']) {
                    $loot = $this->lootFormulas->fleetStrikeLoot(
                        $attacker,
                        $defender,
                        $round,
                        $balanceSnapshot,
                        $aftermath['loot'],
                    );
                }
            } else {
                $computed['planet_damage'] = $incomingPlanetDamage;
                if ($computed['loot_allowed']) {
                    $loot = $this->lootFormulas->fleetStrikeLoot(
                        $attacker,
                        $defender,
                        $round,
                        $balanceSnapshot,
                    );
                }
            }

            $planetDamageResult = $this->applyPlanetDamage($locked, (int) $computed['planet_damage']);

            $survivorIds = $attackerShips->pluck('id')->diff($attackerLosses)->values()->all();
            $survivorCount = count($survivorIds);

            $payload = [
                'outcome' => $computed['outcome']->value,
                'attacker_power' => $computed['attacker_power'],
                'defender_power' => $computed['defender_power'],
                'attacker_roll' => $computed['attacker_roll'],
                'defender_roll' => $computed['defender_roll'],
                'attacker_ships_lost' => count($attackerLosses),
                'defender_ships_lost' => count($defenderLosses),
                'attacker_survivor_ids' => $survivorIds,
                'loot' => $loot,
                'planet_damage' => $planetDamageResult,
                'target_planet_id' => $locked->target_planet_id,
                'origin_planet_id' => $locked->origin_planet_id,
                'fleet_id' => $locked->fleet_id,
                'reinforcements' => $reinforcementMerge['contributions'],
                'interceptions' => $this->supportIntegration->interceptionLog($locked->fresh()),
                'balance_settings' => $balanceSnapshot,
                'defense_layers' => array_merge($defenseLayersPayload, [
                    'mitigation' => $defenseMitigationReport,
                    'wear' => $layerWearReport,
                    'laser_retaliation' => $laserRetaliation['report'],
                ]),
            ];

            $battle = $locked->battle;
            if ($battle !== null) {
                $this->battleResolution->resolveFleetStrike(
                    $battle,
                    $computed['attacker_power'],
                    $computed['defender_power'],
                    $computed['attacker_roll'],
                    $computed['defender_roll'],
                    $computed['outcome'],
                    $payload,
                );
            }

            $nextStatus = $survivorCount === 0 ? FleetStrikeStatus::Returned : FleetStrikeStatus::Resolved;

            $locked->update([
                'status' => $nextStatus,
                'combat_outcome' => $computed['outcome']->value,
                'combat_resolved_at' => now(),
                'result_payload' => $payload,
                'ship_ids' => $survivorIds,
                'ship_count' => $survivorCount,
            ]);

            return $locked->fresh();
        });

        if ($locked->combat_resolved_at !== null && $survivorCount > 0 && $locked->return_timed_queue_item_id === null) {
            $this->strikeQueue->scheduleReturnTransit($locked, $survivorCount);
            $locked = $locked->fresh();
        }

        $this->supportIntegration->finalizeSupportAfterBattle($locked);

        return $locked;
    }

    /**
     * @param  Collection<int, Ship>  $ships
     * @return list<int>
     */
    private function applyShipLosses(Collection $ships, float $fraction): array
    {
        if ($ships->isEmpty() || $fraction <= 0) {
            return [];
        }

        $lossCount = min($ships->count(), max(0, (int) floor($ships->count() * $fraction)));
        if ($lossCount === 0 && $fraction > 0 && $ships->count() > 0) {
            $lossCount = 1;
        }

        $lostIds = $ships->take($lossCount)->pluck('id')->all();
        Ship::query()->whereIn('id', $lostIds)->delete();

        return $lostIds;
    }

    /**
     * @return array{applied: int, defense_integrity: int}
     */
    private function applyPlanetDamage(FleetStrike $strike, int $damage): array
    {
        if ($damage <= 0) {
            return ['applied' => 0, 'defense_integrity' => 100];
        }

        $assignment = RoundPlanetAssignment::query()
            ->where('user_id', $strike->target_user_id)
            ->where('planet_id', $strike->target_planet_id)
            ->where('game_round_id', $strike->game_round_id)
            ->lockForUpdate()
            ->first();

        if ($assignment === null) {
            return ['applied' => 0, 'defense_integrity' => 0];
        }

        $meta = is_array($assignment->meta) ? $assignment->meta : [];
        $integrity = (int) ($meta['defense_integrity'] ?? 100);
        $next = max(0, $integrity - $damage);
        $meta['defense_integrity'] = $next;
        $meta['last_strike_damage_at'] = now()->toIso8601String();
        $assignment->update(['meta' => $meta]);

        return ['applied' => $damage, 'defense_integrity' => $next];
    }
}
