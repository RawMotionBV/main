<?php

namespace App\Services\Combat;

use App\Enums\FleetSupportMissionStatus;
use App\Enums\FleetSupportMissionType;
use App\Enums\ShipStatus;
use App\Models\FleetSupportMission;
use App\Models\Ship;
use App\Models\TimedQueueItem;
use Illuminate\Support\Facades\DB;

final class FleetSupportArrivalService
{
    public function __construct(
        private FleetSupportTargetCatalogService $targets,
        private FleetSupportInterceptionService $interception,
        private FleetSupportReturnQueueService $returnQueue,
        private FleetSupportNotificationService $notifications,
    ) {}

    public function handleTransitComplete(TimedQueueItem $item): void
    {
        $mission = FleetSupportMission::query()
            ->where('timed_queue_item_id', $item->id)
            ->first();

        if ($mission === null) {
            return;
        }

        DB::transaction(function () use ($mission): void {
            /** @var FleetSupportMission $locked */
            $locked = FleetSupportMission::query()->whereKey($mission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== FleetSupportMissionStatus::EnRoute) {
                return;
            }

            $deadline = $locked->defense_deadline_at ?? ($locked->fleet_strike_id
                ? $this->targets->strikeDefenseDeadline($locked->fleetStrike)
                : null);

            if ($deadline !== null && now()->greaterThan($deadline)) {
                $locked->update(['status' => FleetSupportMissionStatus::Expired]);
                $this->releaseShipsToIdle($locked);
                $this->notifications->missionExpired($locked);

                return;
            }

            if ($locked->mission_type === FleetSupportMissionType::Interception) {
                $this->interception->applyIfEligible($locked->fresh());
                $locked = $locked->fresh();
                $survivors = count($locked->ship_ids ?? []);
                $this->returnQueue->scheduleReturn($locked, $survivors);

                return;
            }

            $locked->update([
                'status' => FleetSupportMissionStatus::Stationed,
            ]);

            $this->notifications->missionStationed($locked->fresh(['beneficiary', 'targetPlanet']));
        });
    }

    private function releaseShipsToIdle(FleetSupportMission $mission): void
    {
        $ids = $mission->ship_ids ?? [];
        if ($ids === []) {
            return;
        }

        Ship::query()->whereIn('id', $ids)->update(['status' => ShipStatus::Idle]);
    }
}
