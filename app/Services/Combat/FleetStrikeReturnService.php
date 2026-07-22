<?php

namespace App\Services\Combat;

use App\Enums\ShipStatus;
use App\Enums\FleetStrikeStatus;
use App\Models\FleetStrike;
use App\Models\Ship;
use App\Models\TimedQueueItem;
use Illuminate\Support\Facades\DB;

final class FleetStrikeReturnService
{
    public function handleReturnComplete(TimedQueueItem $item): void
    {
        $strike = FleetStrike::query()
            ->where('return_timed_queue_item_id', $item->id)
            ->first();

        if ($strike === null) {
            $strikeId = (int) ($item->meta['fleet_strike_id'] ?? $item->subject_key);
            $strike = FleetStrike::query()->find($strikeId);
        }

        if ($strike === null) {
            return;
        }

        DB::transaction(function () use ($strike): void {
            /** @var FleetStrike $locked */
            $locked = FleetStrike::query()->whereKey($strike->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === FleetStrikeStatus::Returned) {
                return;
            }

            $shipIds = $locked->ship_ids ?? [];
            if ($shipIds !== []) {
                Ship::query()
                    ->whereIn('id', $shipIds)
                    ->update(['status' => ShipStatus::Idle]);
            }

            $locked->update(['status' => FleetStrikeStatus::Returned]);
        });
    }
}
