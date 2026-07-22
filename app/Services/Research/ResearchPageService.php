<?php

namespace App\Services\Research;

use App\Enums\ResearchPlayerStatus;
use App\Models\GameRound;
use App\Models\ResearchCategory;
use App\Models\ResearchDefinition;
use App\Models\User;
use App\Services\Queues\TimedQueueService;
use App\Support\ResourceMap;
use Illuminate\Support\Collection;

final class ResearchPageService
{
    public function __construct(
        private ResearchProgressService $progress,
        private TimedQueueService $timedQueueService,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function categoryBlocksFor(User $user, ?GameRound $round = null): array
    {
        $definitions = ResearchDefinition::query()
            ->where('is_active', true)
            ->with(['category', 'prerequisites:id,title,key'])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        $byCategory = $definitions->groupBy(fn (ResearchDefinition $d) => $d->research_category_id ?? 0);

        $categories = ResearchCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $blocks = [];

        foreach ($categories as $category) {
            /** @var Collection<int, ResearchDefinition> $items */
            $items = $byCategory->get($category->id, collect());
            if ($items->isEmpty()) {
                continue;
            }

            $blocks[] = $this->blockFromCategory($category, $items, $user, $round);
        }

        $uncategorized = $byCategory->get(0, collect());
        if ($uncategorized->isNotEmpty()) {
            $blocks[] = [
                'key' => 'general',
                'name' => __('General'),
                'description' => null,
                'researches' => $this->mapResearches($uncategorized, $user, $round),
            ];
        }

        return $blocks;
    }

    /**
     * @param  Collection<int, ResearchDefinition>  $items
     * @return array<string, mixed>
     */
    private function blockFromCategory(ResearchCategory $category, Collection $items, User $user, ?GameRound $round): array
    {
        return [
            'key' => $category->key,
            'name' => $category->name,
            'description' => $category->description,
            'researches' => $this->mapResearches($items, $user, $round),
        ];
    }

    /**
     * @param  Collection<int, ResearchDefinition>  $items
     * @return list<array<string, mixed>>
     */
    private function mapResearches(Collection $items, User $user, ?GameRound $round): array
    {
        $out = [];

        foreach ($items as $definition) {
            $status = $this->progress->statusFor($user, $definition, $round);
            $costs = ResourceMap::nonZeroAmounts($definition->normalizedCosts());

            $out[] = [
                'id' => $definition->id,
                'key' => $definition->key,
                'title' => $definition->title,
                'description' => $definition->description,
                'build_seconds' => $definition->build_seconds,
                'costs' => $costs,
                'cost_labels' => $this->costLabels($costs),
                'status' => $status->value,
                'status_label' => $this->statusLabel($status),
                'can_start' => $status === ResearchPlayerStatus::Available,
                'queue_action_label' => $this->queueActionLabel($user, $round),
                'prerequisites' => $definition->prerequisites->map(fn (ResearchDefinition $p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'completed' => $this->progress->statusFor($user, $p, $round) === ResearchPlayerStatus::Completed,
                ])->values()->all(),
                'missing_prerequisites' => $status === ResearchPlayerStatus::Locked
                    ? $this->progress->missingPrerequisites($user, $definition, $round)
                    : [],
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, int>  $costs
     * @return list<array{key: string, label: string, amount: int}>
     */
    private function costLabels(array $costs): array
    {
        $labels = [];
        foreach ($costs as $key => $amount) {
            $labels[] = [
                'key' => $key,
                'label' => ResourceMap::label($key),
                'amount' => $amount,
            ];
        }

        return $labels;
    }

    private function statusLabel(ResearchPlayerStatus $status): string
    {
        return match ($status) {
            ResearchPlayerStatus::Locked => __('Locked'),
            ResearchPlayerStatus::Available => __('Available'),
            ResearchPlayerStatus::Queued => __('Queued'),
            ResearchPlayerStatus::InProgress => __('In progress'),
            ResearchPlayerStatus::Completed => __('Completed'),
        };
    }

    private function queueActionLabel(User $user, ?GameRound $round): string
    {
        $hasActive = $this->timedQueueService->researchPanelForUser($user)['active'] !== null;

        return $hasActive ? __('Add to queue') : __('Start research');
    }
}
