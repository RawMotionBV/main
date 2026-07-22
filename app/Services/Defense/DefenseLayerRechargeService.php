<?php

namespace App\Services\Defense;

use App\Enums\DefenseLayerState;
use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\PlanetDefenseLayer;
use App\Models\RoundPlanetAssignment;
use App\Models\TimedQueueItem;
use Illuminate\Support\Facades\DB;

final class DefenseLayerRechargeService
{
    public function schedule(PlanetDefenseLayer $layer, RoundPlanetAssignment $assignment): ?TimedQueueItem
    {
        if ($layer->recharge_timed_queue_item_id !== null) {
            return TimedQueueItem::query()->find($layer->recharge_timed_queue_item_id);
        }

        $stats = is_array($layer->combat_stats) ? $layer->combat_stats : [];
        $seconds = max(60, (int) ($stats['recharge_seconds'] ?? config('planet_defense.default_recharge_seconds', 7200)));

        return DB::transaction(function () use ($layer, $assignment, $seconds): TimedQueueItem {
            /** @var PlanetDefenseLayer $locked */
            $locked = PlanetDefenseLayer::query()->whereKey($layer->id)->lockForUpdate()->firstOrFail();

            if ($locked->recharge_timed_queue_item_id !== null) {
                return TimedQueueItem::query()->findOrFail($locked->recharge_timed_queue_item_id);
            }

            $starts = now();
            $completes = $starts->copy()->addSeconds($seconds);

            $item = TimedQueueItem::query()->create([
                'user_id' => $assignment->user_id,
                'game_round_id' => $assignment->game_round_id,
                'queue_type' => TimedQueueType::DefenseLayerRecharge,
                'subject_key' => (string) $locked->id,
                'quantity' => 1,
                'status' => TimedQueueStatus::Active,
                'position' => 1,
                'cost_snapshot' => [],
                'duration_seconds' => $seconds,
                'started_at' => $starts,
                'completes_at' => $completes,
                'meta' => [
                    'planet_defense_layer_id' => $locked->id,
                    'layer_key' => $locked->layer_key,
                    'title' => __('Recharging :layer', ['layer' => $locked->layer_key]),
                ],
            ]);

            $locked->update([
                'state' => DefenseLayerState::Recharging,
                'recharge_timed_queue_item_id' => $item->id,
                'recharges_at' => $completes,
            ]);

            return $item;
        });
    }

    public function completeRecharge(TimedQueueItem $item): void
    {
        $layerId = (int) ($item->meta['planet_defense_layer_id'] ?? $item->subject_key);
        if ($layerId <= 0) {
            return;
        }

        DB::transaction(function () use ($layerId): void {
            /** @var PlanetDefenseLayer|null $layer */
            $layer = PlanetDefenseLayer::query()->lockForUpdate()->find($layerId);
            if ($layer === null) {
                return;
            }

            $layer->update([
                'state' => DefenseLayerState::Active,
                'current_hp' => $layer->max_hp,
                'recharge_timed_queue_item_id' => null,
                'recharges_at' => null,
            ]);
        });
    }
}
