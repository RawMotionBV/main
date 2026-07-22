<?php

namespace App\Services\Queues;

use App\Models\ResearchDefinition;
use App\Models\ShipDefinition;
use App\Models\User;

class TimedQueueCatalogService
{
    public function __construct(
        private TimedQueueService $timedQueueService,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function researchOptionsFor(User $user): array
    {
        $definitions = ResearchDefinition::query()
            ->where('is_active', true)
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn('research_definitions', 'sort_order'),
                fn ($q) => $q->orderBy('sort_order'),
            )
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        $out = [];
        foreach ($definitions as $definition) {
            $blocked = null;
            $canEnqueue = true;

            if ($this->timedQueueService->hasCompletedResearch($user, $definition->id)) {
                $canEnqueue = false;
                $blocked = __('Already researched');
            } else {
                foreach ($definition->prerequisiteIds() as $reqId) {
                    if (! $this->timedQueueService->hasCompletedResearch($user, $reqId)) {
                        $canEnqueue = false;
                        $blocked = __('Missing prerequisites');
                        break;
                    }
                }
            }

            $out[] = [
                'id' => $definition->id,
                'key' => $definition->key,
                'title' => $definition->title,
                'description' => $definition->description,
                'costs' => $definition->normalizedCosts(),
                'build_seconds' => $definition->build_seconds,
                'can_enqueue' => $canEnqueue,
                'blocked_reason' => $blocked,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function shipyardOptionsFor(User $user): array
    {
        $definitions = ShipDefinition::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $out = [];
        foreach ($definitions as $definition) {
            $blocked = null;
            $canEnqueue = true;

            foreach ($definition->prerequisite_research_ids ?? [] as $reqId) {
                if (! $this->timedQueueService->hasCompletedResearch($user, (int) $reqId)) {
                    $canEnqueue = false;
                    $blocked = __('Missing prerequisites');
                    break;
                }
            }

            $out[] = [
                'id' => $definition->id,
                'key' => $definition->key,
                'name' => $definition->name,
                'ship_class' => $definition->ship_class,
                'costs' => $definition->normalizedCosts(),
                'build_seconds' => $definition->build_seconds,
                'can_enqueue' => $canEnqueue,
                'blocked_reason' => $blocked,
            ];
        }

        return $out;
    }
}
