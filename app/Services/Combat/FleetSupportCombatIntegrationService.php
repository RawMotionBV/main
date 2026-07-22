<?php

namespace App\Services\Combat;

use App\Enums\FleetSupportMissionStatus;
use App\Enums\FleetSupportMissionType;
use App\Models\FleetStrike;
use App\Models\FleetSupportMission;
use App\Models\Ship;
use App\Models\User;
use App\Support\CombatPower;
use Illuminate\Support\Collection;

final class FleetSupportCombatIntegrationService
{
    public function __construct(
        private FleetSupportReturnQueueService $returnQueue,
    ) {}

    /**
     * @return array{
     *     defender_ships: Collection<int, Ship>,
     *     contributions: list<array<string, mixed>>
     * }
     */
    public function mergeReinforcements(FleetStrike $strike, User $defender, Collection $defenderShips): array
    {
        $missions = FleetSupportMission::query()
            ->where('game_round_id', $strike->game_round_id)
            ->where('target_planet_id', $strike->target_planet_id)
            ->where('beneficiary_user_id', $defender->id)
            ->where('mission_type', FleetSupportMissionType::Reinforcement)
            ->where('status', FleetSupportMissionStatus::Stationed)
            ->lockForUpdate()
            ->get();

        $contributions = [];
        $merged = $defenderShips;

        foreach ($missions as $mission) {
            $shipIds = $mission->ship_ids ?? [];
            if ($shipIds === []) {
                continue;
            }

            $ships = Ship::query()->whereIn('id', $shipIds)->get();
            if ($ships->isEmpty()) {
                continue;
            }

            $merged = $merged->merge($ships);
            $contributions[] = [
                'mission_id' => $mission->id,
                'supporter_user_id' => $mission->user_id,
                'ship_count' => $ships->count(),
                'power' => (int) $ships->sum(fn (Ship $s) => CombatPower::shipContribution($s)),
            ];

            $mission->update([
                'applied_at' => now(),
                'status' => FleetSupportMissionStatus::Applied,
                'result_payload' => ['role' => 'reinforcement_in_battle'],
            ]);
        }

        return [
            'defender_ships' => $merged->unique('id')->values(),
            'contributions' => $contributions,
        ];
    }

    public function finalizeSupportAfterBattle(FleetStrike $strike): void
    {
        $missions = FleetSupportMission::query()
            ->where('target_planet_id', $strike->target_planet_id)
            ->whereIn('status', [FleetSupportMissionStatus::Stationed, FleetSupportMissionStatus::Applied, FleetSupportMissionStatus::Intercepted])
            ->where('game_round_id', $strike->game_round_id)
            ->get();

        foreach ($missions as $mission) {
            if ($mission->status === FleetSupportMissionStatus::Returning
                || $mission->status === FleetSupportMissionStatus::Returned) {
                continue;
            }

            if ($mission->mission_type === FleetSupportMissionType::Reinforcement
                && $mission->status === FleetSupportMissionStatus::Stationed) {
                $mission->update(['status' => FleetSupportMissionStatus::Expired]);
                Ship::query()->whereIn('id', $mission->ship_ids ?? [])->update(['status' => \App\Enums\ShipStatus::Idle]);

                continue;
            }

            $survivors = count($mission->ship_ids ?? []);
            if ($survivors > 0 && $mission->return_timed_queue_item_id === null) {
                $this->returnQueue->scheduleReturn($mission, $survivors);
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function interceptionLog(FleetStrike $strike): array
    {
        $meta = is_array($strike->meta) ? $strike->meta : [];

        return $meta['interceptions'] ?? [];
    }
}
