<?php

namespace App\Services\Combat;

use App\Enums\FleetStrikeStatus;
use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\FleetStrike;
use App\Models\TimedQueueItem;
use App\Services\Balance\TravelTimingService;
use Illuminate\Support\Facades\DB;

final class FleetStrikeQueueService
{
    public function __construct(
        private TravelTimingService $travelTiming,
    ) {}

    public function scheduleCombatResolution(FleetStrike $strike): TimedQueueItem
    {
        if ($strike->combat_timed_queue_item_id !== null) {
            return TimedQueueItem::query()->findOrFail($strike->combat_timed_queue_item_id);
        }

        $seconds = $this->travelTiming->fleetStrikeEngagementSeconds();

        return DB::transaction(function () use ($strike, $seconds): TimedQueueItem {
            /** @var FleetStrike $locked */
            $locked = FleetStrike::query()->whereKey($strike->id)->lockForUpdate()->firstOrFail();

            if ($locked->combat_timed_queue_item_id !== null) {
                return TimedQueueItem::query()->findOrFail($locked->combat_timed_queue_item_id);
            }

            $starts = now();
            $completes = $starts->copy()->addSeconds($seconds);

            $item = TimedQueueItem::query()->create([
                'user_id' => $locked->user_id,
                'game_round_id' => $locked->game_round_id,
                'queue_type' => TimedQueueType::FleetStrikeCombat,
                'subject_key' => (string) $locked->id,
                'quantity' => 1,
                'status' => TimedQueueStatus::Active,
                'position' => 1,
                'cost_snapshot' => [],
                'duration_seconds' => $seconds,
                'started_at' => $starts,
                'completes_at' => $completes,
                'meta' => [
                    'fleet_strike_id' => $locked->id,
                    'title' => __('Engagement at :world', ['world' => $locked->targetPlanet?->name ?? '?']),
                ],
            ]);

            $locked->update([
                'combat_timed_queue_item_id' => $item->id,
                'status' => FleetStrikeStatus::EngagementReady,
            ]);

            return $item;
        });
    }

    public function scheduleReturnTransit(FleetStrike $strike, int $survivorCount): TimedQueueItem
    {
        if ($survivorCount < 1) {
            $strike->update(['status' => FleetStrikeStatus::Returned]);

            return TimedQueueItem::query()->make();
        }

        if ($strike->return_timed_queue_item_id !== null) {
            return TimedQueueItem::query()->findOrFail($strike->return_timed_queue_item_id);
        }

        $travelSeconds = $this->travelTiming->returnLegSeconds((int) $strike->travel_seconds);
        $starts = now();
        $completes = $starts->copy()->addSeconds($travelSeconds);

        return DB::transaction(function () use ($strike, $survivorCount, $travelSeconds, $starts, $completes): TimedQueueItem {
            /** @var FleetStrike $locked */
            $locked = FleetStrike::query()->whereKey($strike->id)->lockForUpdate()->firstOrFail();

            if ($locked->return_timed_queue_item_id !== null) {
                return TimedQueueItem::query()->findOrFail($locked->return_timed_queue_item_id);
            }

            $item = TimedQueueItem::query()->create([
                'user_id' => $locked->user_id,
                'game_round_id' => $locked->game_round_id,
                'queue_type' => TimedQueueType::FleetStrikeReturn,
                'subject_key' => (string) $locked->id,
                'quantity' => $survivorCount,
                'status' => TimedQueueStatus::Active,
                'position' => 1,
                'cost_snapshot' => [],
                'duration_seconds' => $travelSeconds,
                'started_at' => $starts,
                'completes_at' => $completes,
                'meta' => [
                    'fleet_strike_id' => $locked->id,
                    'fleet_id' => $locked->fleet_id,
                    'origin_planet_id' => $locked->origin_planet_id,
                    'title' => __('Return leg — :fleet', ['fleet' => $locked->fleet?->name ?? __('Fleet')]),
                ],
            ]);

            $locked->update([
                'return_timed_queue_item_id' => $item->id,
                'status' => FleetStrikeStatus::Returning,
            ]);

            return $item;
        });
    }
}
