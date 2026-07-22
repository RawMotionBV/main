<?php

namespace App\Services\Economy;

use App\Models\RoundPlanetAssignment;
use App\Support\ResourceMap;

class BuildingEffectService
{
    /**
     * @return array{
     *     production_flat: array<string, float>,
     *     production_percent: array<string, float>,
     *     storage_flat: array<string, float>
     * }
     */
    public function computeForAssignment(?RoundPlanetAssignment $assignment): array
    {
        $effects = [
            'production_flat' => array_fill_keys(ResourceMap::keys(), 0.0),
            'production_percent' => array_fill_keys(ResourceMap::keys(), 0.0),
            'storage_flat' => array_fill_keys(ResourceMap::keys(), 0.0),
        ];

        if ($assignment === null) {
            return $effects;
        }

        $assignment->loadMissing('buildings.definition');

        foreach ($assignment->buildings as $building) {
            if ($building->definition === null) {
                continue;
            }

            $level = max(1, (int) $building->level);

            foreach (($building->definition->effects_json ?? []) as $effect) {
                if (! is_array($effect)) {
                    continue;
                }

                $type = (string) ($effect['effect_type'] ?? '');
                $resourceKey = strtolower(trim((string) ($effect['resource_key'] ?? '')));
                $targetKeys = $this->resolveEffectResourceKeys($resourceKey);

                if ($targetKeys === []) {
                    continue;
                }

                $flat = (float) ($effect['flat'] ?? 0);
                $percent = (float) ($effect['percent'] ?? 0);

                foreach ($targetKeys as $key) {
                    if ($type === 'production') {
                        $effects['production_flat'][$key] += $flat * $level;
                        $effects['production_percent'][$key] += $percent * $level;
                    }

                    if ($type === 'storage') {
                        $effects['storage_flat'][$key] += $flat * $level;
                    }
                }
            }
        }

        return $effects;
    }

    /**
     * @return list<string>
     */
    private function resolveEffectResourceKeys(string $resourceKey): array
    {
        if ($resourceKey === '*' || $resourceKey === 'all') {
            return ResourceMap::keys();
        }

        $canonical = ResourceMap::resolveKey($resourceKey);

        if ($canonical === null) {
            return [];
        }

        return [$canonical];
    }
}
