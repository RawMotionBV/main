<?php

namespace App\Services\Research;

use App\Models\ResearchDefinition;

/**
 * Read-only view of config/defense_research_tree.php for labels and UI grouping.
 */
final class DefenseResearchTreeCatalog
{
    /**
     * @return array<string, array{name: string, description: string|null, sort_order: int}>
     */
    public function branches(): array
    {
        $branches = config('defense_research_tree.branches', []);

        return is_array($branches) ? $branches : [];
    }

    public function tierLabel(string $tier): string
    {
        $labels = config('defense_research_tree.tier_labels', []);
        if (is_array($labels) && isset($labels[$tier]) && is_string($labels[$tier])) {
            return __($labels[$tier]);
        }

        return ucfirst(str_replace('_', ' ', $tier));
    }

    public function branchLabel(string $branchKey): string
    {
        $branch = $this->branches()[$branchKey] ?? null;
        if (is_array($branch) && isset($branch['name'])) {
            return __((string) $branch['name']);
        }

        return ucfirst(str_replace('_', ' ', $branchKey));
    }

    public function branchDescription(string $branchKey): ?string
    {
        $branch = $this->branches()[$branchKey] ?? null;
        if (! is_array($branch)) {
            return null;
        }
        $desc = $branch['description'] ?? null;

        return is_string($desc) && $desc !== '' ? __($desc) : null;
    }

    /**
     * @return array{branch: string|null, tier: string|null, tier_label: string|null}
     */
    public function metaForDefinition(ResearchDefinition $definition): array
    {
        $effect = is_array($definition->effect_json) ? $definition->effect_json : [];
        $branch = isset($effect['branch']) && is_string($effect['branch']) ? $effect['branch'] : null;
        $tier = isset($effect['tier']) && is_string($effect['tier']) ? $effect['tier'] : null;

        return [
            'branch' => $branch,
            'tier' => $tier,
            'tier_label' => $tier !== null ? $this->tierLabel($tier) : null,
        ];
    }

    public function isDefenseCategoryKey(?string $categoryKey): bool
    {
        $key = config('defense_research_tree.category.key');

        return is_string($categoryKey) && is_string($key) && $categoryKey === $key;
    }

    /**
     * @return list<string>
     */
    public function branchSortOrder(): array
    {
        $branches = $this->branches();
        uasort($branches, fn (array $a, array $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        return array_keys($branches);
    }
}
