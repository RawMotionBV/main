<?php

namespace App\Support\Tasks;

use App\Enums\TimedQueueStatus;
use App\Models\TimedQueueItem;
use App\Support\QueueTimer;
use Illuminate\Support\Collection;

/**
 * Shared UI contract for queue panels (research, buildings, shipyard, future combat).
 */
final class GameTaskPresenter
{
    /**
     * @return array{
     *     has_active: bool,
     *     queue_length: int,
     *     active: array<string, mixed>|null,
     *     queued: list<array<string, mixed>>
     * }
     */
    public static function panelFromItems(Collection $items): array
    {
        $active = $items->firstWhere('status', TimedQueueStatus::Active);
        $queued = $items->where('status', TimedQueueStatus::Queued)->sortBy('position')->values();

        $cursor = $active?->completes_at ?? now();
        $queuedOut = [];
        $position = 1;

        foreach ($queued as $item) {
            $queuedOut[] = self::queuedRow($item, $position, $cursor);
            $cursor = $cursor->copy()->addSeconds($item->duration_seconds);
            $position++;
        }

        return [
            'has_active' => $active !== null,
            'queue_length' => $queued->count(),
            'active' => $active ? self::activeRow($active) : null,
            'queued' => $queuedOut,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function activeRow(TimedQueueItem $item): array
    {
        $meta = $item->meta ?? [];
        $remaining = QueueTimer::remainingSeconds($item);
        $scope = GameTaskScope::fromItem($item);

        return [
            'id' => $item->id,
            'task_type' => $item->queue_type->value,
            'task_group' => \App\Enums\GameTaskGroup::fromQueueType($item->queue_type)->value,
            'title' => (string) ($meta['title'] ?? $item->subject_key),
            'owner_label' => $scope['owner_label'],
            'scope_key' => $scope['scope_key'],
            'duration_seconds' => $item->duration_seconds,
            'remaining_seconds' => $remaining,
            'remaining_label' => QueueTimer::formatRemaining($remaining),
            'progress_percent' => QueueTimer::progressPercent($item),
            'completes_at_iso' => $item->completes_at?->toIso8601String(),
            'completes_label' => QueueTimer::completesLabel($item->completes_at),
            'status' => $item->status->value,
            'cost_snapshot' => $item->cost_snapshot ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function queuedRow(TimedQueueItem $item, int $position, \Carbon\CarbonInterface $estimatedStart): array
    {
        $meta = $item->meta ?? [];

        return [
            'id' => $item->id,
            'position' => $position,
            'task_type' => $item->queue_type->value,
            'title' => (string) ($meta['title'] ?? $item->subject_key),
            'duration_seconds' => $item->duration_seconds,
            'duration_label' => QueueTimer::formatDuration($item->duration_seconds),
            'estimated_start_label' => __('Starts ~ :time UTC', ['time' => $estimatedStart->format('M j, H:i')]),
            'status' => $item->status->value,
        ];
    }
}
