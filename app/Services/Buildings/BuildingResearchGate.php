<?php

namespace App\Services\Buildings;

use App\Models\BuildingDefinition;
use App\Models\GameRound;
use App\Models\ResearchDefinition;
use App\Models\User;
use App\Services\Defense\DefenseBuildingCatalog;
use App\Services\Queues\TimedQueueService;
use Illuminate\Validation\ValidationException;

/**
 * Central gate: building definitions declare required research in prerequisites JSON.
 */
final class BuildingResearchGate
{
    public function __construct(
        private TimedQueueService $timedQueue,
        private DefenseBuildingCatalog $defenseBuildings,
    ) {}

    public function researchMet(
        User $user,
        BuildingDefinition $definition,
        int $targetLevel,
        ?GameRound $round = null,
    ): bool {
        return $this->missingResearch($user, $definition, $targetLevel, $round) === [];
    }

    /**
     * @return list<array{key: string, title: string}>
     */
    public function missingResearch(
        User $user,
        BuildingDefinition $definition,
        int $targetLevel,
        ?GameRound $round = null,
    ): array {
        $requiredKeys = $this->requiredResearchKeys($definition, $targetLevel);
        if ($requiredKeys === []) {
            return [];
        }

        $definitions = ResearchDefinition::query()
            ->whereIn('key', $requiredKeys)
            ->get()
            ->keyBy('key');

        $missing = [];
        foreach ($requiredKeys as $key) {
            $research = $definitions->get($key);
            if ($research === null) {
                continue;
            }
            if (! $this->timedQueue->hasCompletedResearch($user, $research->id, $round)) {
                $missing[] = [
                    'key' => $key,
                    'title' => $research->title,
                ];
            }
        }

        return $missing;
    }

    /**
     * @throws ValidationException
     */
    public function assertResearchMet(
        User $user,
        BuildingDefinition $definition,
        int $targetLevel,
        ?GameRound $round = null,
    ): void {
        $missing = $this->missingResearch($user, $definition, $targetLevel, $round);
        if ($missing === []) {
            return;
        }

        throw ValidationException::withMessages([
            'research' => __('Complete required research first: :list', [
                'list' => collect($missing)->pluck('title')->join(', '),
            ]),
        ]);
    }

    /**
     * @return list<string>
     */
    public function requiredResearchKeys(BuildingDefinition $definition, int $targetLevel): array
    {
        $prerequisites = is_array($definition->prerequisites) ? $definition->prerequisites : [];
        $keys = [];

        foreach ($prerequisites['research'] ?? [] as $key) {
            if (is_string($key) && $key !== '') {
                $keys[] = $key;
            }
        }

        $byLevel = $prerequisites['research_by_level'] ?? [];
        if (is_array($byLevel)) {
            foreach ($byLevel as $level => $levelKeys) {
                if ((int) $level === $targetLevel && is_array($levelKeys)) {
                    foreach ($levelKeys as $key) {
                        if (is_string($key) && $key !== '') {
                            $keys[] = $key;
                        }
                    }
                }
            }
        }

        if ($keys === [] && $this->defenseBuildings->has($definition->key)) {
            $keys = $this->defenseBuildings->requiredResearchKeys($definition->key, $targetLevel);
        }

        return array_values(array_unique($keys));
    }

    /**
     * @return list<string>
     */
    public function unlockedByResearchKeys(ResearchDefinition $research): array
    {
        $effect = is_array($research->effect_json) ? $research->effect_json : [];
        if (($effect['type'] ?? '') !== 'unlock_buildings') {
            return [];
        }

        $keys = $effect['building_keys'] ?? [];

        return is_array($keys)
            ? array_values(array_filter($keys, fn ($k) => is_string($k) && $k !== ''))
            : [];
    }
}
