<?php

namespace App\Services\Buildings;

use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\RoundPlanetAssignment;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Queues\TimedQueueService;
use App\Support\QueueTimer;
use Carbon\CarbonInterface;

final class BuildingQueuePresenterService
{
    public function __construct(
        private TimedQueueService $timedQueueService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function presentForAssignment(User $user, RoundPlanetAssignment $assignment): array
    {
        $scopeMeta = ['planet_scope' => 'assignment:'.$assignment->id];
        $items = $this->timedQueueService->buildingQueueForPlanet($user, $scopeMeta);

        $active = $items->firstWhere('status', TimedQueueStatus::Active);
        $queued = $items->where('status', TimedQueueStatus::Queued)->values();

        $cursor = $active?->completes_at ?? now();
        $queuedPresented = [];
        $position = 1;

        foreach ($queued as $item) {
            $queuedPresented[] = $this->mapQueuedItem($item, $position, $cursor);
            $cursor = $cursor->copy()->addSeconds($item->duration_seconds);
            $position++;
        }

        return [
            'planet_id' => $assignment->planet_id,
            'assignment_id' => $assignment->id,
            'has_active' => $active !== null,
            'queue_length' => $queued->count(),
            'active' => $active ? $this->mapActiveItem($active) : null,
            'queued' => $queuedPresented,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function dashboardSummary(User $user): ?array
    {
        $roundId = GameRound::active()?->id;
        if ($roundId === null) {
            return null;
        }

        $active = TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('queue_type', TimedQueueType::Building)
            ->where('status', TimedQueueStatus::Active)
            ->where('game_round_id', $roundId)
            ->orderBy('completes_at')
            ->first();

        if ($active === null) {
            return null;
        }

        $meta = $active->meta ?? [];
        $planetId = (int) ($meta['planet_id'] ?? 0);
        $planetName = $planetId > 0 ? Planet::query()->whereKey($planetId)->value('name') : null;
        $mapped = $this->mapActiveItem($active);

        $queuedCount = TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('queue_type', TimedQueueType::Building)
            ->where('status', TimedQueueStatus::Queued)
            ->where('game_round_id', $roundId)
            ->when(isset($meta['planet_scope']), fn ($q) => $q->where('meta->planet_scope', $meta['planet_scope']))
            ->count();

        return array_merge($mapped, [
            'planet_name' => $planetName,
            'planet_id' => $planetId,
            'queued_count' => $queuedCount,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function mapActiveItem(TimedQueueItem $item): array
    {
        $meta = $item->meta ?? [];
        $remaining = QueueTimer::remainingSeconds($item);

        return [
            'id' => $item->id,
            'title' => (string) ($meta['title'] ?? $item->subject_key),
            'action' => (string) ($meta['action'] ?? 'construct'),
            'slot_label' => isset($meta['slot_index'])
                ? __('Slot :n', ['n' => ((int) $meta['slot_index']) + 1])
                : null,
            'duration_seconds' => $item->duration_seconds,
            'remaining_seconds' => $remaining,
            'remaining_label' => QueueTimer::formatRemaining($remaining),
            'progress_percent' => QueueTimer::progressPercent($item),
            'completes_at_iso' => $item->completes_at?->toIso8601String(),
            'completes_label' => QueueTimer::completesLabel($item->completes_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapQueuedItem(TimedQueueItem $item, int $position, CarbonInterface $estimatedStart): array
    {
        $meta = $item->meta ?? [];

        return [
            'id' => $item->id,
            'position' => $position,
            'title' => (string) ($meta['title'] ?? $item->subject_key),
            'action' => (string) ($meta['action'] ?? 'construct'),
            'duration_seconds' => $item->duration_seconds,
            'duration_label' => QueueTimer::formatDuration($item->duration_seconds),
            'estimated_start_label' => __('Starts ~ :time UTC', ['time' => $estimatedStart->format('M j, H:i')]),
        ];
    }
}
