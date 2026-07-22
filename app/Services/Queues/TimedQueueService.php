<?php

namespace App\Services\Queues;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Exceptions\InsufficientResourcesException;
use App\Models\EventLog;
use App\Models\GameRound;
use App\Models\PlayerResource;
use App\Models\ResearchDefinition;
use App\Models\ShipDefinition;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Economy\ResourceLedgerService;
use App\Services\Tasks\GameTaskHandlerRegistry;
use App\Support\GalacticSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimedQueueService
{
    public function __construct(
        private GameTaskHandlerRegistry $taskHandlers,
        private ResourceLedgerService $resourceLedgerService,
    ) {}

    /**
     * Lazy catch-up for a single commander (dashboard load).
     */
    public function syncForUser(User $user): void
    {
        $this->processDueForUser($user);
    }

    /**
     * @return array{processed: int, errors: int}
     */
    public function processAllDue(): array
    {
        $processed = 0;
        $errors = 0;

        $userIds = TimedQueueItem::query()
            ->where('status', TimedQueueStatus::Active)
            ->whereNotNull('completes_at')
            ->where('completes_at', '<=', now())
            ->distinct()
            ->pluck('user_id');

        foreach ($userIds as $userId) {
            $user = User::query()->find($userId);
            if ($user === null) {
                continue;
            }

            try {
                $processed += $this->processDueForUser($user);
            } catch (\Throwable) {
                $errors++;
            }
        }

        return ['processed' => $processed, 'errors' => $errors];
    }

    public function enqueueResearch(User $user, int $researchDefinitionId): TimedQueueItem
    {
        $definition = ResearchDefinition::query()
            ->where('is_active', true)
            ->findOrFail($researchDefinitionId);

        $this->assertPrerequisiteIds($user, $definition->prerequisiteIds());
        $this->assertNotAlreadyResearchingOrComplete($user, $researchDefinitionId);

        $costs = $definition->normalizedCosts();
        $duration = $this->scaledResearchDurationSeconds($definition->build_seconds);

        return $this->enqueue(
            $user,
            TimedQueueType::Research,
            (string) $researchDefinitionId,
            1,
            $costs,
            $duration,
            [
                'title' => $definition->title,
                'per_unit_build_seconds' => $definition->build_seconds,
                'effect_json' => $definition->effect_json,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $scopeMeta  planet_scope, planet_id, etc.
     */
    public function enqueueShipyard(
        User $user,
        int $shipDefinitionId,
        int $quantity = 1,
        array $scopeMeta = [],
        ?int $gameRoundId = null,
    ): TimedQueueItem {
        $quantity = max(1, min(99, $quantity));

        $definition = ShipDefinition::query()
            ->where('is_active', true)
            ->findOrFail($shipDefinitionId);

        if ($scopeMeta === []) {
            $this->assertPrerequisiteIds($user, array_map('intval', $definition->prerequisite_research_ids ?? []));
        }

        $unitCosts = $definition->normalizedCosts();
        $totalCosts = [];
        foreach ($unitCosts as $resource => $amount) {
            $totalCosts[$resource] = $amount * $quantity;
        }

        $perShipSeconds = (int) $definition->build_seconds;
        $duration = $this->scaledShipyardDurationSeconds($perShipSeconds * $quantity);

        $title = $quantity > 1
            ? __(':name × :qty', ['name' => $definition->name, 'qty' => $quantity])
            : $definition->name;

        $meta = array_merge($scopeMeta, [
            'title' => $title,
            'per_unit_build_seconds' => $perShipSeconds,
            'ship_class' => $definition->ship_class,
            'ship_definition_id' => $definition->id,
            'ship_stats_snapshot' => [
                'max_health' => (int) $definition->max_health,
                'attack' => (int) $definition->attack,
                'defense' => (int) $definition->defense,
                'speed' => (int) $definition->speed,
                'repair_cost_credits' => (int) $definition->repair_cost_credits,
            ],
        ]);

        return $this->enqueue(
            $user,
            TimedQueueType::Shipyard,
            (string) $shipDefinitionId,
            $quantity,
            $totalCosts,
            $duration,
            $meta,
            $gameRoundId,
        );
    }

    /**
     * @param  array<string, int>  $costs
     * @param  array<string, mixed>  $meta
     */
    public function enqueueBuilding(
        User $user,
        string $definitionKey,
        array $costs,
        int $durationSeconds,
        array $meta,
        ?int $gameRoundId = null,
    ): TimedQueueItem {
        return $this->enqueue(
            $user,
            TimedQueueType::Building,
            $definitionKey,
            1,
            $costs,
            $durationSeconds,
            $meta,
            $gameRoundId,
        );
    }

    public function cancel(User $user, TimedQueueItem $item): void
    {
        if ($item->user_id !== $user->id) {
            abort(403);
        }

        if (! in_array($item->status, [TimedQueueStatus::Queued, TimedQueueStatus::Active], true)) {
            throw ValidationException::withMessages([
                'queue' => __('This queue item cannot be cancelled.'),
            ]);
        }

        DB::transaction(function () use ($user, $item): void {
            $locked = TimedQueueItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [TimedQueueStatus::Queued, TimedQueueStatus::Active], true)) {
                return;
            }

            $wasActive = $locked->status === TimedQueueStatus::Active;
            $refundPercent = $wasActive
                ? (int) GalacticSettings::get('queues.active_cancel_refund_percent', 0)
                : 100;

            if ($refundPercent > 0 && $locked->cost_snapshot) {
                $this->refundCosts($user, $locked->cost_snapshot, $refundPercent);
            }

            $locked->update([
                'status' => TimedQueueStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            if ($wasActive) {
                $this->activateNextInQueue($user, $locked->queue_type, $locked->meta);
            } else {
                $this->reindexQueuedPositions($user, $locked->queue_type, $locked->meta);
            }
        });
    }

    /**
     * @return list<TimedQueueItem>
     */
    public function activeTimersForUser(User $user, int $limit = 2): array
    {
        $roundId = GameRound::active()?->id;

        return TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('status', TimedQueueStatus::Active)
            ->when($roundId !== null, function ($q) use ($roundId): void {
                $q->where(function ($inner) use ($roundId): void {
                    $inner->where('queue_type', '!=', TimedQueueType::Research)
                        ->orWhere('game_round_id', $roundId);
                });
            })
            ->orderByRaw("CASE WHEN queue_type = 'research' THEN 0 ELSE 1 END")
            ->orderBy('completes_at')
            ->limit($limit)
            ->get()
            ->all();
    }

    public function researchPanelForUser(User $user): array
    {
        return $this->panelForUser($user, TimedQueueType::Research, GameRound::active());
    }

    public function panelForUser(User $user, TimedQueueType $type, ?GameRound $round = null): array
    {
        $roundId = $type === TimedQueueType::Research
            ? ($round?->id ?? GameRound::active()?->id)
            : null;

        $items = TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('queue_type', $type)
            ->when($roundId !== null, fn ($q) => $q->where('game_round_id', $roundId))
            ->whereIn('status', [TimedQueueStatus::Active, TimedQueueStatus::Queued])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('position')
            ->get();

        return [
            'active' => $items->firstWhere('status', TimedQueueStatus::Active),
            'queued' => $items->where('status', TimedQueueStatus::Queued)->values(),
        ];
    }

    /**
     * @return Collection<int, TimedQueueItem>
     */
    public function stuckItems(int $graceMinutes = 2): Collection
    {
        return TimedQueueItem::query()
            ->with('user')
            ->where('status', TimedQueueStatus::Active)
            ->whereNotNull('completes_at')
            ->where('completes_at', '<', now()->subMinutes($graceMinutes))
            ->orderBy('completes_at')
            ->get();
    }

    public function forceComplete(TimedQueueItem $item): void
    {
        $user = $item->user;
        if ($user === null) {
            $user = User::query()->findOrFail($item->user_id);
        }

        DB::transaction(function () use ($user, $item): void {
            $locked = TimedQueueItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== TimedQueueStatus::Active) {
                return;
            }

            $locked->update(['completes_at' => now()]);
            $this->completeItem($locked);
            $this->activateNextInQueue($user, $locked->queue_type, $locked->meta);
        });
    }

    public function adminCancel(TimedQueueItem $item, bool $refundFull = true): void
    {
        $user = User::query()->findOrFail($item->user_id);

        DB::transaction(function () use ($user, $item, $refundFull): void {
            $locked = TimedQueueItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [TimedQueueStatus::Queued, TimedQueueStatus::Active], true)) {
                return;
            }

            $wasActive = $locked->status === TimedQueueStatus::Active;

            if ($refundFull && $locked->cost_snapshot) {
                $this->refundCosts($user, $locked->cost_snapshot, 100);
            }

            $locked->update([
                'status' => TimedQueueStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            if ($wasActive) {
                $this->activateNextInQueue($user, $locked->queue_type, $locked->meta);
            } else {
                $this->reindexQueuedPositions($user, $locked->queue_type, $locked->meta);
            }
        });
    }

    public function hasCompletedResearch(User $user, int $researchDefinitionId, ?GameRound $round = null): bool
    {
        $roundId = $round?->id ?? GameRound::active()?->id;

        return TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('queue_type', TimedQueueType::Research)
            ->where('subject_key', (string) $researchDefinitionId)
            ->where('status', TimedQueueStatus::Completed)
            ->when($roundId !== null, fn ($q) => $q->where('game_round_id', $roundId))
            ->exists();
    }

    private function processDueForUser(User $user): int
    {
        $processed = 0;

        DB::transaction(function () use ($user, &$processed): void {
            while (true) {
                $active = TimedQueueItem::query()
                    ->where('user_id', $user->id)
                    ->where('status', TimedQueueStatus::Active)
                    ->lockForUpdate()
                    ->orderBy('completes_at')
                    ->first();

                if ($active === null || ! $active->isDue()) {
                    break;
                }

                $this->completeItem($active);
                $processed++;
                $this->activateNextInQueue($user, $active->queue_type, $active->meta);
            }
        });

        return $processed;
    }

    /**
     * @param  array<string, int>  $costs
     * @param  array<string, mixed>  $meta
     */
    private function enqueue(
        User $user,
        TimedQueueType $type,
        string $subjectKey,
        int $quantity,
        array $costs,
        int $durationSeconds,
        array $meta,
        ?int $gameRoundId = null,
    ): TimedQueueItem {
        $costs = \App\Support\ResourceMap::normalizeAmounts($costs);

        return DB::transaction(function () use ($user, $type, $subjectKey, $quantity, $costs, $durationSeconds, $meta, $gameRoundId): TimedQueueItem {
            $this->deductCosts($user, $costs);

            $roundId = $gameRoundId ?? GameRound::active()?->id;

            $scopeQuery = $this->scopedQueueQuery($user, $type, $meta);

            $hasActive = (clone $scopeQuery)
                ->where('status', TimedQueueStatus::Active)
                ->lockForUpdate()
                ->exists();

            $nextPosition = (int) (clone $scopeQuery)
                ->whereIn('status', [TimedQueueStatus::Queued, TimedQueueStatus::Active])
                ->max('position');

            $status = $hasActive ? TimedQueueStatus::Queued : TimedQueueStatus::Active;
            $startedAt = $status === TimedQueueStatus::Active ? now() : null;
            $completesAt = $status === TimedQueueStatus::Active ? now()->addSeconds($durationSeconds) : null;

            return TimedQueueItem::query()->create([
                'user_id' => $user->id,
                'game_round_id' => $roundId,
                'queue_type' => $type,
                'subject_key' => $subjectKey,
                'quantity' => $quantity,
                'status' => $status,
                'position' => $nextPosition + 1,
                'cost_snapshot' => $costs,
                'duration_seconds' => $durationSeconds,
                'started_at' => $startedAt,
                'completes_at' => $completesAt,
                'meta' => $meta,
            ]);
        });
    }

    private function completeItem(TimedQueueItem $item): void
    {
        $item->update([
            'status' => TimedQueueStatus::Completed,
            'completed_at' => now(),
        ]);

        $this->taskHandlers->forItem($item)->complete($item);
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    private function activateNextInQueue(User $user, TimedQueueType $type, ?array $meta = null): void
    {
        while (true) {
            $next = $this->scopedQueueQuery($user, $type, $meta)
                ->where('status', TimedQueueStatus::Queued)
                ->orderBy('position')
                ->lockForUpdate()
                ->first();

            if ($next === null) {
                return;
            }

            $handler = $this->taskHandlers->forType($type);

            if (! $handler->canActivate($user, $next)) {
                $this->cancelInvalidQueuedItem($user, $next, $handler);

                continue;
            }

            $next->update([
                'status' => TimedQueueStatus::Active,
                'started_at' => now(),
                'completes_at' => now()->addSeconds($next->duration_seconds),
            ]);

            return;
        }
    }

    private function cancelInvalidQueuedItem(User $user, TimedQueueItem $item, GameTaskHandler $handler): void
    {
        if ($item->cost_snapshot) {
            $this->refundCosts($user, $item->cost_snapshot, 100);
        }

        $item->update([
            'status' => TimedQueueStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        EventLog::query()->create([
            'user_id' => $user->id,
            'category' => $handler->auditCategory(),
            'title' => match ($handler->taskGroup()) {
                \App\Enums\GameTaskGroup::ResearchQueue => __('Research queue item removed'),
                \App\Enums\GameTaskGroup::BuildingQueue => __('Construction queue item removed'),
                default => __('Queue item removed'),
            },
            'body' => $handler->invalidActivationMessage(),
            'happened_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    private function reindexQueuedPositions(User $user, TimedQueueType $type, ?array $meta = null): void
    {
        $queued = $this->scopedQueueQuery($user, $type, $meta)
            ->where('status', TimedQueueStatus::Queued)
            ->orderBy('position')
            ->get();

        $position = 1;
        foreach ($queued as $row) {
            if ($row->position !== $position) {
                $row->update(['position' => $position]);
            }
            $position++;
        }
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    private function scopedQueueQuery(User $user, TimedQueueType $type, ?array $meta): \Illuminate\Database\Eloquent\Builder
    {
        $query = TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('queue_type', $type);

        if ($type === TimedQueueType::Research) {
            $roundId = GameRound::active()?->id;
            if ($roundId !== null) {
                $query->where('game_round_id', $roundId);
            }
        }

        if ($type === TimedQueueType::Building) {
            $scope = is_array($meta) ? ($meta['planet_scope'] ?? null) : null;
            if ($scope !== null) {
                $query->where('meta->planet_scope', $scope);
            }
        }

        if ($type === TimedQueueType::Shipyard) {
            $roundId = GameRound::active()?->id;
            if ($roundId !== null) {
                $query->where('game_round_id', $roundId);
            }

            $scope = is_array($meta) ? ($meta['planet_scope'] ?? null) : null;
            if ($scope !== null) {
                $query->where('meta->planet_scope', $scope);
            }
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return Collection<int, TimedQueueItem>
     */
    public function buildingQueueForPlanet(User $user, array $meta): Collection
    {
        return $this->scopedQueueQuery($user, TimedQueueType::Building, $meta)
            ->whereIn('status', [TimedQueueStatus::Active, TimedQueueStatus::Queued])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('position')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return Collection<int, TimedQueueItem>
     */
    public function shipyardQueueForPlanet(User $user, array $meta): Collection
    {
        return $this->scopedQueueQuery($user, TimedQueueType::Shipyard, $meta)
            ->whereIn('status', [TimedQueueStatus::Active, TimedQueueStatus::Queued])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('position')
            ->get();
    }

    public function shipyardPanelForAssignment(User $user, array $scopeMeta): array
    {
        $items = $this->shipyardQueueForPlanet($user, $scopeMeta);

        return [
            'active' => $items->firstWhere('status', TimedQueueStatus::Active),
            'queued' => $items->where('status', TimedQueueStatus::Queued)->values(),
        ];
    }

    /**
     * @param  list<int>  $prerequisiteIds
     */
    private function assertPrerequisiteIds(User $user, array $prerequisiteIds): void
    {
        foreach ($prerequisiteIds as $researchId) {
            if (! $this->hasCompletedResearch($user, (int) $researchId)) {
                throw ValidationException::withMessages([
                    'prerequisites' => __('Required research is not complete.'),
                ]);
            }
        }
    }

    private function assertNotAlreadyResearchingOrComplete(User $user, int $researchDefinitionId): void
    {
        if ($this->hasCompletedResearch($user, $researchDefinitionId)) {
            throw ValidationException::withMessages([
                'research' => __('This research is already complete.'),
            ]);
        }

        $pending = TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('queue_type', TimedQueueType::Research)
            ->where('subject_key', (string) $researchDefinitionId)
            ->whereIn('status', [TimedQueueStatus::Queued, TimedQueueStatus::Active])
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages([
                'research' => __('This research is already in your queue.'),
            ]);
        }
    }

    /**
     * @param  array<string, int>  $costs
     */
    private function deductCosts(User $user, array $costs): void
    {
        if ($costs === []) {
            return;
        }

        try {
            $this->resourceLedgerService->deduct($user, GameRound::active(), $costs);
        } catch (InsufficientResourcesException) {
            throw ValidationException::withMessages([
                'resources' => __('Insufficient resources for this queue item.'),
            ]);
        }
    }

    /**
     * @param  array<string, int>  $costs
     */
    private function refundCosts(User $user, array $costs, int $percent): void
    {
        $wallet = PlayerResource::query()->where('user_id', $user->id)->lockForUpdate()->first();
        if ($wallet === null) {
            return;
        }

        foreach ($costs as $resource => $amount) {
            $refund = (int) floor($amount * $percent / 100);
            if ($refund > 0) {
                $wallet->increment($resource, $refund);
            }
        }
    }

    private function scaledResearchDurationSeconds(int $baseSeconds): int
    {
        $multiplier = max(0.1, (float) GalacticSettings::get('balance.research_speed_multiplier', 1));

        return max(1, (int) round($baseSeconds / $multiplier));
    }

    private function scaledShipyardDurationSeconds(int $baseSeconds): int
    {
        $multiplier = max(0.1, (float) GalacticSettings::get('balance.build_speed_multiplier', 1));

        return max(1, (int) round($baseSeconds / $multiplier));
    }
}
