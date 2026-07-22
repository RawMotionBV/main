<?php

namespace App\Services\Combat;

use App\Enums\FleetSupportMissionStatus;
use App\Enums\ShipStatus;
use App\Models\EventLog;
use App\Models\FleetSupportMission;
use App\Models\Ship;
use App\Models\TimedQueueItem;

final class FleetSupportReturnService
{
    public function handleReturnComplete(TimedQueueItem $item): void
    {
        $mission = FleetSupportMission::query()
            ->where('return_timed_queue_item_id', $item->id)
            ->first();

        if ($mission === null) {
            $missionId = (int) ($item->meta['fleet_support_mission_id'] ?? $item->subject_key);
            $mission = FleetSupportMission::query()->find($missionId);
        }

        if ($mission === null || $mission->status === FleetSupportMissionStatus::Returned) {
            return;
        }

        $shipIds = $mission->ship_ids ?? [];
        if ($shipIds !== []) {
            Ship::query()->whereIn('id', $shipIds)->update(['status' => ShipStatus::Idle]);
        }

        $mission->update(['status' => FleetSupportMissionStatus::Returned]);

        EventLog::query()->create([
            'user_id' => $mission->user_id,
            'category' => 'combat',
            'title' => __('Support fleet returned'),
            'body' => __('Mission #:id — hulls restored to idle.', ['id' => $mission->id]),
            'happened_at' => now(),
        ]);
    }
}
