<?php

namespace App\Services\Combat;

use App\Enums\FleetSupportMissionStatus;
use App\Enums\FleetSupportMissionType;
use App\Enums\ShipStatus;
use App\Models\FleetStrike;
use App\Models\FleetSupportMission;
use App\Models\Ship;
use App\Support\CombatPower;
use App\Support\GalacticSettings;
use Illuminate\Support\Facades\DB;

final class FleetSupportInterceptionService
{
    public function __construct(
        private FleetSupportTargetCatalogService $targets,
        private FleetSupportNotificationService $notifications,
    ) {}

    public function applyIfEligible(FleetSupportMission $mission): FleetSupportMission
    {
        if ($mission->mission_type !== FleetSupportMissionType::Interception) {
            return $mission;
        }

        if ($mission->applied_at !== null) {
            return $mission;
        }

        return DB::transaction(function () use ($mission): FleetSupportMission {
            /** @var FleetSupportMission $locked */
            $locked = FleetSupportMission::query()->whereKey($mission->id)->lockForUpdate()->firstOrFail();

            if ($locked->applied_at !== null) {
                return $locked;
            }

            $strike = FleetStrike::query()->whereKey($locked->fleet_strike_id)->lockForUpdate()->first();
            if ($strike === null || $strike->combat_resolved_at !== null) {
                $locked->update(['status' => FleetSupportMissionStatus::Expired]);

                return $locked->fresh();
            }

            $deadline = $this->targets->strikeDefenseDeadline($strike);
            if ($deadline !== null && now()->greaterThan($deadline)) {
                $locked->update(['status' => FleetSupportMissionStatus::Expired]);

                return $locked->fresh();
            }

            $interceptorShips = Ship::query()->whereIn('id', $locked->ship_ids ?? [])->get();
            $attackerShips = Ship::query()
                ->whereIn('id', $strike->ship_ids ?? [])
                ->where('status', ShipStatus::Deployed)
                ->get();

            $interceptorPower = (int) $interceptorShips->sum(fn (Ship $s) => CombatPower::shipContribution($s));
            $attackerPower = max(1, (int) $attackerShips->sum(fn (Ship $s) => CombatPower::shipContribution($s)));

            $ratio = (float) GalacticSettings::get('war.fleet_support.interception_power_ratio', config('galactic.war.fleet_support.interception_power_ratio', 0.85));

            $assignment = \App\Models\RoundPlanetAssignment::query()
                ->where('planet_id', $strike->target_planet_id)
                ->where('game_round_id', $strike->game_round_id)
                ->where('user_id', $strike->target_user_id)
                ->first();
            if ($assignment !== null) {
                $defense = app(\App\Services\Defense\DefenseCombatIntegrationService::class)->prepare($assignment);
                $ratio *= (1 + (float) ($defense['interception_resistance'] ?? 0));
            }

            $relative = $interceptorPower / $attackerPower;

            $attackerLossFraction = (float) GalacticSettings::get('war.fleet_support.interception_attacker_loss', config('galactic.war.fleet_support.interception_attacker_loss', 0.25));
            $interceptorLossFraction = (float) GalacticSettings::get('war.fleet_support.interception_interceptor_loss', config('galactic.war.fleet_support.interception_interceptor_loss', 0.15));
            $forceRetreat = false;

            if ($relative >= $ratio * 1.25) {
                $attackerLossFraction = min(0.85, $attackerLossFraction + 0.25);
                $forceRetreat = (bool) config('galactic.war.fleet_support.interception_force_retreat_on_dominance', true);
            } elseif ($relative < $ratio * 0.5) {
                $attackerLossFraction *= 0.35;
                $interceptorLossFraction = min(0.6, $interceptorLossFraction + 0.2);
            }

            $attackerLossIds = $this->lossIds($attackerShips, $attackerLossFraction);
            $interceptorLossIds = $this->lossIds($interceptorShips, $interceptorLossFraction);

            if ($attackerLossIds !== []) {
                Ship::query()->whereIn('id', $attackerLossIds)->delete();
            }
            if ($interceptorLossIds !== []) {
                Ship::query()->whereIn('id', $interceptorLossIds)->delete();
            }

            $remainingAttackerIds = $attackerShips->pluck('id')->diff($attackerLossIds)->values()->all();
            $remainingInterceptorIds = $interceptorShips->pluck('id')->diff($interceptorLossIds)->values()->all();

            $newAttackerPower = (int) Ship::query()->whereIn('id', $remainingAttackerIds)->get()
                ->sum(fn (Ship $s) => CombatPower::shipContribution($s));

            $strikeMeta = is_array($strike->meta) ? $strike->meta : [];
            $strikeMeta['interceptions'] = array_merge($strikeMeta['interceptions'] ?? [], [[
                'mission_id' => $locked->id,
                'interceptor_user_id' => $locked->user_id,
                'attacker_ships_lost' => count($attackerLossIds),
                'interceptor_ships_lost' => count($interceptorLossIds),
                'force_retreat_hint' => $forceRetreat,
                'applied_at' => now()->toIso8601String(),
            ]]);

            $strikeUpdate = [
                'ship_ids' => $remainingAttackerIds,
                'ship_count' => count($remainingAttackerIds),
                'attack_power_snapshot' => max(0, $newAttackerPower),
                'meta' => $strikeMeta,
            ];

            if ($forceRetreat && count($remainingAttackerIds) === 0) {
                $strikeUpdate['status'] = \App\Enums\FleetStrikeStatus::Failed;
            }

            $strike->update($strikeUpdate);

            $result = [
                'interceptor_power' => $interceptorPower,
                'attacker_power_before' => $attackerPower,
                'attacker_ships_lost' => count($attackerLossIds),
                'interceptor_ships_lost' => count($interceptorLossIds),
                'force_retreat' => $forceRetreat,
                'remaining_attacker_hulls' => count($remainingAttackerIds),
            ];

            $locked->update([
                'status' => FleetSupportMissionStatus::Intercepted,
                'applied_at' => now(),
                'ship_ids' => $remainingInterceptorIds,
                'ship_count' => count($remainingInterceptorIds),
                'result_payload' => $result,
            ]);

            $this->notifications->missionApplied($locked->fresh(['beneficiary', 'targetPlanet', 'fleetStrike']));

            return $locked->fresh();
        });
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Ship>  $ships
     * @return list<int>
     */
    private function lossIds($ships, float $fraction): array
    {
        if ($ships->isEmpty() || $fraction <= 0) {
            return [];
        }

        $lossCount = min($ships->count(), max(0, (int) floor($ships->count() * $fraction)));
        if ($lossCount === 0 && $fraction > 0) {
            $lossCount = 1;
        }

        return $ships->take($lossCount)->pluck('id')->all();
    }
}
