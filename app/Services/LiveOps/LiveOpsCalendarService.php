<?php

namespace App\Services\LiveOps;

use App\Enums\GameRoundStatus;
use App\Enums\LiveOpsCalendarItemStatus;
use App\Enums\LiveOpsCalendarItemType;
use App\Models\GameRound;
use App\Models\LiveOpsCalendarItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

final class LiveOpsCalendarService
{
    /**
     * @param  array{
     *     type?: string,
     *     status?: string,
     *     from?: string|null,
     *     to?: string|null,
     *     include_past?: bool,
     * }  $filters
     * @return array{
     *     upcomingGrouped: Collection<string, Collection<int, LiveOpsCalendarItem>>,
     *     pastGrouped: Collection<string, Collection<int, LiveOpsCalendarItem>>,
     *     overlapWarnings: list<array{item_a: LiveOpsCalendarItem, item_b: LiveOpsCalendarItem}>,
     *     activeRound: GameRound|null,
     *     nextRound: GameRound|null,
     *     suggestRoundEndItem: bool,
     *     filters: array<string, mixed>,
     * }
     */
    public function indexData(array $filters = []): array
    {
        $query = LiveOpsCalendarItem::query()
            ->with(['createdBy:id,name', 'gameRound:id,name,sequence', 'changelogRelease:id,title', 'messageCampaign:id,title', 'worldEvent:id,title'])
            ->orderBy('start_at');

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['from'])) {
            $query->where('start_at', '>=', Carbon::parse($filters['from'])->startOfDay());
        }
        if (! empty($filters['to'])) {
            $query->where('start_at', '<=', Carbon::parse($filters['to'])->endOfDay());
        }

        $items = $query->get();
        $now = now();

        $upcoming = $items->filter(fn (LiveOpsCalendarItem $item) => $item->effectiveEndAt()->gte($now));
        $past = $items->filter(fn (LiveOpsCalendarItem $item) => $item->effectiveEndAt()->lt($now));

        if (empty($filters['include_past'])) {
            $past = collect();
        }

        $activeRound = Schema::hasTable('game_rounds') ? GameRound::active() : null;
        $nextRound = $this->resolveNextRound();

        return [
            'upcomingGrouped' => $this->groupByMonth($upcoming),
            'pastGrouped' => $this->groupByMonth($past->sortByDesc(fn (LiveOpsCalendarItem $i) => $i->start_at->timestamp)),
            'overlapWarnings' => $this->detectOverlaps($items),
            'activeRound' => $activeRound,
            'nextRound' => $nextRound,
            'suggestRoundEndItem' => $this->shouldSuggestRoundEndItem($activeRound, $items),
            'filters' => $filters,
        ];
    }

    /**
     * @param  Collection<int, LiveOpsCalendarItem>  $items
     * @return Collection<string, Collection<int, LiveOpsCalendarItem>>
     */
    private function groupByMonth(Collection $items): Collection
    {
        return $items
            ->groupBy(fn (LiveOpsCalendarItem $item) => $item->start_at->format('Y-m'))
            ->sortKeys();
    }

    /**
     * @param  Collection<int, LiveOpsCalendarItem>  $items
     * @return list<array{item_a: LiveOpsCalendarItem, item_b: LiveOpsCalendarItem}>
     */
    public function detectOverlaps(Collection $items): array
    {
        $major = LiveOpsCalendarItemType::majorOverlapTypes();
        $candidates = $items
            ->filter(function (LiveOpsCalendarItem $item) use ($major): bool {
                if (! in_array($item->type->value, $major, true)) {
                    return false;
                }

                return ! in_array($item->status, [LiveOpsCalendarItemStatus::Cancelled, LiveOpsCalendarItemStatus::Completed], true);
            })
            ->values();

        $warnings = [];
        $count = $candidates->count();
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $candidates[$i];
                $b = $candidates[$j];
                if ($this->rangesOverlap($a, $b)) {
                    $warnings[] = ['item_a' => $a, 'item_b' => $b];
                }
            }
        }

        return $warnings;
    }

    private function rangesOverlap(LiveOpsCalendarItem $a, LiveOpsCalendarItem $b): bool
    {
        $aStart = $a->start_at;
        $aEnd = $a->effectiveEndAt();
        $bStart = $b->start_at;
        $bEnd = $b->effectiveEndAt();

        return $aStart->lte($bEnd) && $bStart->lte($aEnd);
    }

    private function resolveNextRound(): ?GameRound
    {
        if (! Schema::hasTable('game_rounds')) {
            return null;
        }

        return GameRound::query()
            ->where('start_at', '>', now())
            ->whereIn('status', [
                GameRoundStatus::Scheduled->value,
                GameRoundStatus::Draft->value,
                'scheduled',
            ])
            ->orderBy('start_at')
            ->first();
    }

    /**
     * @param  Collection<int, LiveOpsCalendarItem>  $items
     */
    private function shouldSuggestRoundEndItem(?GameRound $activeRound, Collection $items): bool
    {
        if ($activeRound === null || $activeRound->end_at === null) {
            return false;
        }

        $hasRoundEnd = $items->contains(function (LiveOpsCalendarItem $item) use ($activeRound): bool {
            if ($item->type !== LiveOpsCalendarItemType::RoundEnd) {
                return false;
            }
            if ($item->game_round_id === $activeRound->id) {
                return true;
            }

            return $item->start_at->equalTo($activeRound->end_at)
                || ($item->start_at->diffInHours($activeRound->end_at, false) === 0);
        });

        return ! $hasRoundEnd;
    }
}
