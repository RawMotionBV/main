<?php

namespace App\Services\Research;

use App\Models\ResearchDefinition;
use Illuminate\Validation\ValidationException;

final class ResearchPrerequisiteValidator
{
    /**
     * @param  list<int>  $prerequisiteIds
     */
    public function assertValid(ResearchDefinition $definition, array $prerequisiteIds): void
    {
        $prerequisiteIds = array_values(array_unique(array_map('intval', $prerequisiteIds)));
        $selfId = (int) $definition->id;

        if ($selfId > 0 && in_array($selfId, $prerequisiteIds, true)) {
            throw ValidationException::withMessages([
                'prerequisite_research_ids' => __('A research cannot require itself.'),
            ]);
        }

        foreach ($prerequisiteIds as $prerequisiteId) {
            if ($selfId > 0 && $this->wouldCreateCycle($selfId, $prerequisiteId)) {
                throw ValidationException::withMessages([
                    'prerequisite_research_ids' => __('Prerequisite chain would create a circular dependency.'),
                ]);
            }
        }
    }

    private function wouldCreateCycle(int $researchId, int $startPrerequisiteId): bool
    {
        $visited = [];
        $stack = [$startPrerequisiteId];

        while ($stack !== []) {
            $current = array_pop($stack);
            if ($current === $researchId) {
                return true;
            }
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;

            $definition = ResearchDefinition::query()->find($current);
            if ($definition === null) {
                continue;
            }

            foreach ($definition->prerequisiteIds() as $parentId) {
                $stack[] = $parentId;
            }
        }

        return false;
    }
}
