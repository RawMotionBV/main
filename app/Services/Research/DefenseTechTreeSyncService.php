<?php

namespace App\Services\Research;

use App\Models\ResearchCategory;
use App\Models\ResearchDefinition;

final class DefenseTechTreeSyncService
{
    public function sync(): void
    {
        $categoryConfig = config('defense_research_tree.category', []);
        if (! is_array($categoryConfig) || ! isset($categoryConfig['key'])) {
            return;
        }

        $category = ResearchCategory::query()->updateOrCreate(
            ['key' => (string) $categoryConfig['key']],
            [
                'name' => __((string) ($categoryConfig['name'] ?? 'Defense')),
                'description' => isset($categoryConfig['description'])
                    ? __((string) $categoryConfig['description'])
                    : null,
                'sort_order' => (int) ($categoryConfig['sort_order'] ?? 35),
                'is_active' => true,
            ],
        );

        $nodes = config('defense_research_tree.nodes', []);
        if (! is_array($nodes)) {
            return;
        }

        /** @var array<string, ResearchDefinition> $byKey */
        $byKey = [];

        foreach ($nodes as $node) {
            if (! is_array($node) || empty($node['key'])) {
                continue;
            }

            $effect = is_array($node['effect'] ?? null) ? $node['effect'] : [];
            if (isset($node['branch'], $node['tier'])) {
                $effect['branch'] = (string) $node['branch'];
                $effect['tier'] = (string) $node['tier'];
            }

            $definition = ResearchDefinition::query()->updateOrCreate(
                ['key' => (string) $node['key']],
                [
                    'title' => __((string) ($node['title'] ?? $node['key'])),
                    'description' => isset($node['description']) ? __((string) $node['description']) : null,
                    'research_category_id' => $category->id,
                    'cost_json' => is_array($node['cost_json'] ?? null) ? $node['cost_json'] : [],
                    'build_seconds' => (int) ($node['build_seconds'] ?? 60),
                    'sort_order' => (int) ($node['sort_order'] ?? 0),
                    'effect_json' => $effect,
                    'is_active' => true,
                ],
            );

            $byKey[$definition->key] = $definition;
        }

        foreach ($nodes as $node) {
            if (! is_array($node) || empty($node['key'])) {
                continue;
            }
            $definition = $byKey[(string) $node['key']] ?? null;
            if ($definition === null) {
                continue;
            }

            $prerequisiteKeys = is_array($node['prerequisite_keys'] ?? null) ? $node['prerequisite_keys'] : [];
            $prerequisiteIds = [];
            foreach ($prerequisiteKeys as $pKey) {
                if (! is_string($pKey) || $pKey === '') {
                    continue;
                }
                $prerequisite = $byKey[$pKey] ?? ResearchDefinition::query()->where('key', $pKey)->first();
                if ($prerequisite !== null) {
                    $prerequisiteIds[] = $prerequisite->id;
                }
            }

            $definition->syncPrerequisites($prerequisiteIds);
        }
    }
}
