<?php

namespace App\Services\Research;

use App\Enums\TimedQueueType;
use App\Models\ResearchDefinition;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Tasks\GameTaskManager;

final class ResearchQueuePresenterService
{
    public function __construct(
        private GameTaskManager $gameTaskManager,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(User $user): array
    {
        $panel = $this->gameTaskManager->presentPanel($user, TimedQueueType::Research);
        $activeItem = $this->activeItemFromPanel($user);

        if ($panel['active'] !== null && $activeItem !== null) {
            $panel['active']['started_at_label'] = $activeItem->started_at
                ? __('Started :time UTC', ['time' => $activeItem->started_at->format('M j, H:i')])
                : null;
        }

        return array_merge($panel, [
            'next_unlock_titles' => $this->nextUnlockTitles($user, $activeItem),
        ]);
    }

    /**
     * Compact summary for dashboard (active research only).
     *
     * @return array<string, mixed>|null
     */
    public function dashboardSummary(User $user): ?array
    {
        $presented = $this->present($user);
        if ($presented['active'] === null) {
            return null;
        }

        return [
            'title' => $presented['active']['title'],
            'remaining_seconds' => $presented['active']['remaining_seconds'],
            'remaining_label' => $presented['active']['remaining_label'],
            'progress_percent' => $presented['active']['progress_percent'],
            'completes_label' => $presented['active']['completes_label'],
            'queued_count' => $presented['queue_length'],
        ];
    }

    /**
     * @return TimedQueueItem|null
     */
    private function activeItemFromPanel(User $user): ?TimedQueueItem
    {
        return $this->gameTaskManager->rawQueuePanel($user, TimedQueueType::Research)['active'];
    }

    /**
     * @return list<string>
     */
    private function nextUnlockTitles(User $user, ?TimedQueueItem $active): array
    {
        if ($active === null || $active->queue_type !== TimedQueueType::Research) {
            return [];
        }

        $definition = ResearchDefinition::query()->find((int) $active->subject_key);
        if ($definition === null) {
            return [];
        }

        return $definition->unlocks()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('title')
            ->all();
    }
}
