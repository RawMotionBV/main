<?php

namespace App\Services\Research;

use App\Enums\ResearchPlayerStatus;
use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\GameRound;
use App\Models\ResearchDefinition;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Queues\TimedQueueService;

final class ResearchProgressService
{
    public function __construct(
        private TimedQueueService $timedQueueService,
    ) {}

    public function statusFor(User $user, ResearchDefinition $definition, ?GameRound $round = null): ResearchPlayerStatus
    {
        if ($this->timedQueueService->hasCompletedResearch($user, $definition->id, $round)) {
            return ResearchPlayerStatus::Completed;
        }

        $pending = $this->pendingQueueItem($user, $definition->id, $round);
        if ($pending !== null) {
            return $pending->status === TimedQueueStatus::Active
                ? ResearchPlayerStatus::InProgress
                : ResearchPlayerStatus::Queued;
        }

        if ($this->prerequisitesMet($user, $definition, $round)) {
            return ResearchPlayerStatus::Available;
        }

        return ResearchPlayerStatus::Locked;
    }

    public function prerequisitesMet(User $user, ResearchDefinition $definition, ?GameRound $round = null): bool
    {
        foreach ($definition->prerequisiteIds() as $prerequisiteId) {
            if (! $this->timedQueueService->hasCompletedResearch($user, $prerequisiteId, $round)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array{id: int, title: string}>
     */
    public function missingPrerequisites(User $user, ResearchDefinition $definition, ?GameRound $round = null): array
    {
        $missing = [];
        foreach ($definition->prerequisites as $prerequisite) {
            if (! $this->timedQueueService->hasCompletedResearch($user, $prerequisite->id, $round)) {
                $missing[] = [
                    'id' => $prerequisite->id,
                    'title' => $prerequisite->title,
                ];
            }
        }

        return $missing;
    }

    private function pendingQueueItem(User $user, int $researchDefinitionId, ?GameRound $round): ?TimedQueueItem
    {
        $roundId = $round?->id ?? GameRound::active()?->id;

        return TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('queue_type', TimedQueueType::Research)
            ->where('subject_key', (string) $researchDefinitionId)
            ->when($roundId !== null, fn ($q) => $q->where('game_round_id', $roundId))
            ->whereIn('status', [TimedQueueStatus::Queued, TimedQueueStatus::Active])
            ->first();
    }
}
