<?php

namespace App\Services\Tasks;

use App\Enums\TimedQueueType;
use App\Models\GameRound;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Queues\TimedQueueService;
use App\Support\Tasks\GameTaskPresenter;
use Illuminate\Support\Collection;

/**
 * Universal entry point for gameplay timed tasks stored in `timed_queue_items`.
 *
 * Domain enqueue rules stay in feature services (research, buildings, shipyard).
 * Processing, locking and queue ordering stay in {@see TimedQueueService}.
 */
final class GameTaskManager
{
    public function __construct(
        private TimedQueueService $engine,
        private GameTaskHandlerRegistry $handlers,
    ) {}

    public function handlers(): GameTaskHandlerRegistry
    {
        return $this->handlers;
    }

    /**
     * Lazy catch-up when a player loads the dashboard or a gameplay page.
     */
    public function syncForUser(User $user): void
    {
        $this->engine->syncForUser($user);
    }

    /**
     * @return array{processed: int, errors: int}
     */
    public function processAllDue(): array
    {
        return $this->engine->processAllDue();
    }

    /**
     * @return list<TimedQueueItem>
     */
    public function activeTimersForUser(User $user, int $limit = 2): array
    {
        return $this->engine->activeTimersForUser($user, $limit);
    }

    /**
     * Remove all queue tasks tied to a finished season round (player progress queues).
     */
    public function purgeQueuesForRound(GameRound $round): int
    {
        return TimedQueueItem::query()
            ->where('game_round_id', $round->id)
            ->whereIn('queue_type', [
                TimedQueueType::Research->value,
                TimedQueueType::Building->value,
                TimedQueueType::Shipyard->value,
            ])
            ->delete();
    }

    /**
     * @return array{active: TimedQueueItem|null, queued: Collection<int, TimedQueueItem>}
     */
    public function rawQueuePanel(User $user, TimedQueueType $type, ?array $scopeMeta = null): array
    {
        return match ($type) {
            TimedQueueType::Building => (function () use ($user, $scopeMeta): array {
                $items = $this->engine->buildingQueueForPlanet($user, $scopeMeta ?? []);

                return [
                    'active' => $items->firstWhere('status', \App\Enums\TimedQueueStatus::Active),
                    'queued' => $items->where('status', \App\Enums\TimedQueueStatus::Queued)->values(),
                ];
            })(),
            TimedQueueType::Shipyard => (function () use ($user, $scopeMeta): array {
                $items = $this->engine->shipyardQueueForPlanet($user, $scopeMeta ?? []);

                return [
                    'active' => $items->firstWhere('status', \App\Enums\TimedQueueStatus::Active),
                    'queued' => $items->where('status', \App\Enums\TimedQueueStatus::Queued)->values(),
                ];
            })(),
            TimedQueueType::Research => $this->engine->researchPanelForUser($user),
            default => $this->engine->panelForUser($user, $type),
        };
    }

    /**
     * Shared UI panel contract for a queue scope.
     *
     * @param  array<string, mixed>|null  $scopeMeta  e.g. building `planet_scope`
     * @return array{
     *     has_active: bool,
     *     queue_length: int,
     *     active: array<string, mixed>|null,
     *     queued: list<array<string, mixed>>
     * }
     */
    public function presentPanel(User $user, TimedQueueType $type, ?array $scopeMeta = null): array
    {
        $items = match ($type) {
            TimedQueueType::Building => $this->engine->buildingQueueForPlanet($user, $scopeMeta ?? []),
            TimedQueueType::Shipyard => $this->engine->shipyardQueueForPlanet($user, $scopeMeta ?? []),
            TimedQueueType::Research => $this->itemsFromPanel($this->engine->researchPanelForUser($user)),
            default => $this->itemsFromPanel($this->engine->panelForUser($user, $type)),
        };

        return GameTaskPresenter::panelFromItems($items);
    }

    /**
     * @param  array{active: TimedQueueItem|null, queued: Collection<int, TimedQueueItem>}  $panel
     * @return Collection<int, TimedQueueItem>
     */
    private function itemsFromPanel(array $panel): Collection
    {
        return collect([$panel['active']])
            ->merge($panel['queued'])
            ->filter();
    }
}
