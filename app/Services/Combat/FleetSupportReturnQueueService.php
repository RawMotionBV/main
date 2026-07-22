<?php

namespace App\Services\Combat;

use App\Enums\FleetSupportMissionStatus;
use App\Enums\FleetSupportMissionType;
use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\FleetSupportMission;
use App\Models\TimedQueueItem;
use Illuminate\Support\Facades\DB;

final class FleetSupportReturnQueueService
{
    public function scheduleReturn(FleetSupportMission $mission, int $survivorCount): ?TimedQueueItem
    {
        if ($survivorCount < 1) {
            $mission->update(['status' => FleetSupportMissionStatus::Returned]);

            return null;
        }

        if ($mission->return_timed_queue_item_id !== null) {
            return TimedQueueItem::query()->find($mission->return_timed_queue_item_id);
        }

        $travelSeconds = max(60, (int) round($mission->travel_seconds * 0.85));

        return DB::transaction(function () use ($mission, $survivorCount, $travelSeconds): TimedQueueItem {
            /** @var FleetSupportMission $locked */
            $locked = FleetSupportMission::query()->whereKey($mission->id)->lockForUpdate()->firstOrFail();

            if ($locked->return_timed_queue_item_id !== null) {
                return TimedQueueItem::query()->findOrFail($locked->return_timed_queue_item_id);
            }

            $starts = now();
            $item = TimedQueueItem::query()->create([
                'user_id' => $locked->user_id,
                'game_round_id' => $locked->game_round_id,
                'queue_type' => TimedQueueType::FleetSupportReturn,
                'subject_key' => (string) $locked->id,
                'quantity' => $survivorCount,
                'status' => TimedQueueStatus::Active,
                'position' => 1,
                'cost_snapshot' => [],
                'duration_seconds' => $travelSeconds,
                'started_at' => $starts,
                'completes_at' => $starts->copy()->addSeconds($travelSeconds),
                'meta' => [
                    'fleet_support_mission_id' => $locked->id,
                    'title' => __('Support fleet return'),
                ],
            ]);

            $locked->update([
                'return_timed_queue_item_id' => $item->id,
                'status' => FleetSupportMissionStatus::Returning,
            ]);

            return $item;
        });
    }
}
