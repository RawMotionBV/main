<?php

namespace App\Services\Combat;

use App\Enums\FleetStrikeStatus;
use App\Models\FleetStrike;
use App\Models\TimedQueueItem;
use App\Services\War\BattleService;
use Illuminate\Support\Facades\DB;

final class FleetStrikeArrivalService
{
    public function __construct(
        private BattleService $battleService,
        private FleetStrikeQueueService $strikeQueue,
    ) {}

    public function handleTransitComplete(TimedQueueItem $item): void
    {
        $strike = FleetStrike::query()
            ->where('timed_queue_item_id', $item->id)
            ->first();

        if ($strike === null) {
            return;
        }

        DB::transaction(function () use ($strike): void {
            /** @var FleetStrike $locked */
            $locked = FleetStrike::query()->whereKey($strike->id)->lockForUpdate()->firstOrFail();

            if ($locked->combat_timed_queue_item_id !== null) {
                return;
            }

            if ($locked->status !== FleetStrikeStatus::InTransit && $locked->battle_id !== null) {
                return;
            }

            $locked->update(['status' => FleetStrikeStatus::Arrived]);

            if ($locked->battle_id === null) {
                $this->battleService->createAttackFromFleetStrike($locked);
                $locked->refresh();
            }

            $this->strikeQueue->scheduleCombatResolution($locked->fresh());
        });
    }
}
