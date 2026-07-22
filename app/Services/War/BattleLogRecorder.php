<?php

namespace App\Services\War;

use App\Enums\BattleLogEventType;
use App\Enums\BattleLogSide;
use App\Enums\BattleParticipantRole;
use App\Enums\BattleWinnerSide;
use App\Models\Battle;
use App\Models\BattleLog;
use App\Models\BattleLogEvent;
use App\Models\BattleLogFactor;
use App\Models\BattleLogParticipant;
use App\Models\BattleParticipant;
use App\Models\PlayerRoundScoreEvent;
use App\Support\CombatPower;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class BattleLogRecorder
{
    public function __construct(
        private readonly ResearchService $researchService,
        private readonly BattleReportNotifier $notifier,
    ) {}

    /**
     * @param  Collection<int, BattleParticipant>  $participants
     */
    public function recordFromResolution(
        Battle $battle,
        Collection $participants,
        int $attackerPower,
        int $defenderPower,
        int $attackerRoll,
        int $defenderRoll,
        BattleWinnerSide $winner,
        ?string $summaryKeyOverride = null,
        ?array $fleetStrikePayload = null,
    ): BattleLog {
        if (BattleLog::query()->where('battle_id', $battle->id)->exists()) {
            return BattleLog::query()->where('battle_id', $battle->id)->firstOrFail();
        }

        $summaryKey = $summaryKeyOverride ?? ($winner === BattleWinnerSide::Attackers ? 'attackers_win' : 'defenders_win');
        $logWinner = $summaryKey === 'draw' ? null : $winner;
        $resolvedAt = $battle->resolved_at ?? now();

        return DB::transaction(function () use (
            $battle,
            $participants,
            $attackerPower,
            $defenderPower,
            $attackerRoll,
            $defenderRoll,
            $winner,
            $logWinner,
            $summaryKey,
            $resolvedAt,
            $fleetStrikePayload,
        ): BattleLog {
            $snapshots = [
                'attacker_power' => $attackerPower,
                'defender_power' => $defenderPower,
                'attacker_roll' => $attackerRoll,
                'defender_roll' => $defenderRoll,
                'resolution_note' => $battle->resolution_note,
            ];
            if ($fleetStrikePayload !== null) {
                $snapshots['fleet_strike'] = $fleetStrikePayload;
            }

            $log = BattleLog::query()->create([
                'battle_id' => $battle->id,
                'game_round_id' => $battle->game_round_id,
                'status' => 'resolved',
                'winner_side' => $logWinner,
                'attacker_power' => $attackerPower,
                'defender_power' => $defenderPower,
                'resolution_note' => $battle->resolution_note,
                'summary_key' => $summaryKey,
                'battle_snapshots' => $snapshots,
                'resolved_at' => $resolvedAt,
            ]);

            $pointDeltas = $this->pointDeltasForBattle($battle->id, $participants);

            foreach ($participants as $participant) {
                $side = $this->sideForRole($participant->role);
                $ships = $this->shipsCommittedForParticipant($participant, $fleetStrikePayload);

                BattleLogParticipant::query()->create([
                    'battle_log_id' => $log->id,
                    'user_id' => $participant->user_id,
                    'side' => $side,
                    'role' => $participant->role,
                    'ships_committed' => $ships,
                    'power_contribution' => (int) ($participant->effective_power ?? 0),
                    'point_delta' => $pointDeltas[$participant->user_id] ?? 0,
                ]);
            }

            $this->storeAggregateFactors($log, $participants, $attackerPower, $defenderPower, $fleetStrikePayload);

            $this->storeEvents(
                $log,
                $battle,
                $participants,
                $attackerPower,
                $defenderPower,
                $attackerRoll,
                $defenderRoll,
                $winner,
                $pointDeltas,
                $fleetStrikePayload,
            );

            $this->notifier->notifyParticipants($log->fresh([
                'participants.user',
                'battle.participants.user',
                'gameRound',
            ]));

            return $log;
        });
    }

    /**
     * @param  Collection<int, BattleParticipant>  $participants
     * @return array<int, int>
     */
    private function pointDeltasForBattle(int $battleId, Collection $participants): array
    {
        $deltas = [];

        $events = PlayerRoundScoreEvent::query()
            ->with('playerRoundScore')
            ->where('meta->battle_id', $battleId)
            ->get();

        foreach ($events as $event) {
            $userId = $event->playerRoundScore?->user_id;
            if ($userId !== null) {
                $deltas[$userId] = (int) $event->delta;
            }
        }

        if ($deltas !== []) {
            return $deltas;
        }

        foreach ($participants as $participant) {
            $deltas[$participant->user_id] = 0;
        }

        return $deltas;
    }

    /**
     * @param  Collection<int, BattleParticipant>  $participants
     */
    private function storeAggregateFactors(BattleLog $log, Collection $participants, int $attackerPower, int $defenderPower, ?array $fleetStrikePayload = null): void
    {
        $attackers = $participants->filter(fn (BattleParticipant $p) => $this->sideForRole($p->role) === BattleLogSide::Attack);
        $defenders = $participants->filter(fn (BattleParticipant $p) => $this->sideForRole($p->role) === BattleLogSide::Defense);

        $shipsTotal = $participants->sum(fn (BattleParticipant $p) => CombatPower::combatReadyShips($p->user)->count());

        BattleLogFactor::query()->create([
            'battle_log_id' => $log->id,
            'factor_key' => 'ships_total',
            'meta' => ['count' => $shipsTotal],
        ]);

        BattleLogFactor::query()->create([
            'battle_log_id' => $log->id,
            'factor_key' => 'attack_power_total',
            'meta' => ['value' => $attackerPower],
        ]);

        BattleLogFactor::query()->create([
            'battle_log_id' => $log->id,
            'factor_key' => 'defense_power_total',
            'meta' => ['value' => $defenderPower],
        ]);

        $rocketsPct = $this->averageResearchPercent($attackers, 'ground_rockets', 'attack_percent_per_level');
        $lasersPct = $this->averageResearchPercent($attackers, 'ground_lasers', 'attack_percent_per_level');

        BattleLogFactor::query()->create([
            'battle_log_id' => $log->id,
            'factor_key' => 'rockets_pct',
            'meta' => ['percent' => $rocketsPct],
        ]);

        BattleLogFactor::query()->create([
            'battle_log_id' => $log->id,
            'factor_key' => 'lasers_pct',
            'meta' => ['percent' => $lasersPct],
        ]);

        $supportPower = (int) $defenders
            ->filter(fn (BattleParticipant $p) => $p->role === BattleParticipantRole::SupportDefender)
            ->sum(fn (BattleParticipant $p) => (int) ($p->effective_power ?? 0));

        BattleLogFactor::query()->create([
            'battle_log_id' => $log->id,
            'factor_key' => 'support_power',
            'meta' => ['value' => $supportPower],
        ]);

        if ($fleetStrikePayload !== null && is_array($fleetStrikePayload['defense_layers'] ?? null)) {
            $def = $fleetStrikePayload['defense_layers'];
            BattleLogFactor::query()->create([
                'battle_log_id' => $log->id,
                'factor_key' => 'planetary_defense',
                'meta' => [
                    'power_bonus' => (int) ($def['power_bonus'] ?? 0),
                    'laser_defense_power' => (int) ($def['laser_defense_power'] ?? 0),
                    'structures_engaged' => (int) ($def['structures_engaged'] ?? 0),
                    'shield_absorbed' => (int) ($def['mitigation']['shield_absorbed'] ?? 0),
                ],
            ]);
        }
    }

    /**
     * @param  Collection<int, BattleParticipant>  $sideParticipants
     */
    private function averageResearchPercent(Collection $sideParticipants, string $key, string $configField): float
    {
        if ($sideParticipants->isEmpty()) {
            return 0.0;
        }

        $definitions = config('galactic.war.research', []);
        $perLevel = (float) ($definitions[$key][$configField] ?? 0);
        $total = 0.0;

        foreach ($sideParticipants as $participant) {
            $level = $this->researchService->levelFor($participant->user, $key);
            $total += $level * $perLevel;
        }

        return round($total / $sideParticipants->count(), 2);
    }

    /**
     * @param  Collection<int, BattleParticipant>  $participants
     * @param  array<int, int>  $pointDeltas
     */
    private function storeEvents(
        BattleLog $log,
        Battle $battle,
        Collection $participants,
        int $attackerPower,
        int $defenderPower,
        int $attackerRoll,
        int $defenderRoll,
        BattleWinnerSide $winner,
        array $pointDeltas,
        ?array $fleetStrikePayload = null,
    ): void {
        $events = [
            [
                'sequence' => 1,
                'event_type' => BattleLogEventType::BattleStarted,
                'payload' => [
                    'battle_id' => $battle->id,
                    'game_round_id' => $battle->game_round_id,
                    'participant_count' => $participants->count(),
                ],
            ],
            [
                'sequence' => 2,
                'event_type' => BattleLogEventType::PowerComputed,
                'payload' => [
                    'attacker_power' => $attackerPower,
                    'defender_power' => $defenderPower,
                    'attacker_roll' => $attackerRoll,
                    'defender_roll' => $defenderRoll,
                ],
            ],
            [
                'sequence' => 3,
                'event_type' => BattleLogEventType::OutcomeDecided,
                'payload' => [
                    'winner_side' => $winner->value,
                    'summary_key' => $log->summary_key,
                ],
            ],
            [
                'sequence' => 4,
                'event_type' => BattleLogEventType::ScoresApplied,
                'payload' => [
                    'point_deltas' => $pointDeltas,
                ],
            ],
        ];

        $sequence = 5;
        if ($fleetStrikePayload !== null) {
            $events[] = [
                'sequence' => $sequence++,
                'event_type' => BattleLogEventType::ShipLossesApplied,
                'payload' => [
                    'attacker_ships_lost' => $fleetStrikePayload['attacker_ships_lost'] ?? 0,
                    'defender_ships_lost' => $fleetStrikePayload['defender_ships_lost'] ?? 0,
                ],
            ];
            if (($fleetStrikePayload['loot'] ?? []) !== []) {
                $events[] = [
                    'sequence' => $sequence++,
                    'event_type' => BattleLogEventType::LootTransferred,
                    'payload' => ['loot' => $fleetStrikePayload['loot']],
                ];
            }
            if (($fleetStrikePayload['planet_damage']['applied'] ?? $fleetStrikePayload['planet_damage'] ?? 0) > 0) {
                $events[] = [
                    'sequence' => $sequence++,
                    'event_type' => BattleLogEventType::PlanetDamaged,
                    'payload' => [
                        'damage' => is_array($fleetStrikePayload['planet_damage'] ?? null)
                            ? $fleetStrikePayload['planet_damage']
                            : ['applied' => $fleetStrikePayload['planet_damage']],
                    ],
                ];
            }
            if (($fleetStrikePayload['defense_layers'] ?? null) !== null) {
                $events[] = [
                    'sequence' => $sequence++,
                    'event_type' => BattleLogEventType::DefenseLayersApplied,
                    'payload' => $fleetStrikePayload['defense_layers'],
                ];
            }
        }

        foreach ($events as $event) {
            BattleLogEvent::query()->create([
                'battle_log_id' => $log->id,
                'sequence' => $event['sequence'],
                'event_type' => $event['event_type'],
                'payload' => $event['payload'],
            ]);
        }
    }

    private function sideForRole(BattleParticipantRole $role): BattleLogSide
    {
        return match ($role) {
            BattleParticipantRole::PrimaryAttacker,
            BattleParticipantRole::CoAttacker => BattleLogSide::Attack,
            BattleParticipantRole::PrimaryDefender,
            BattleParticipantRole::SupportDefender => BattleLogSide::Defense,
        };
    }

    /**
     * @param  array<string, mixed>|null  $fleetStrikePayload
     */
    private function shipsCommittedForParticipant(BattleParticipant $participant, ?array $fleetStrikePayload): int
    {
        if ($fleetStrikePayload === null) {
            return CombatPower::combatReadyShips($participant->user)->count();
        }

        if (in_array($participant->role, [BattleParticipantRole::PrimaryAttacker, BattleParticipantRole::CoAttacker], true)) {
            $lost = (int) ($fleetStrikePayload['attacker_ships_lost'] ?? 0);
            $survivors = count($fleetStrikePayload['attacker_survivor_ids'] ?? []);

            return $lost + $survivors;
        }

        $lost = (int) ($fleetStrikePayload['defender_ships_lost'] ?? 0);

        return max($lost, CombatPower::combatReadyShips($participant->user)->count());
    }
}
