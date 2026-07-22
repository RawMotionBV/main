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
                $type = (string) ($effect['effect_type'] ?? '');
                $resourceKey = (string) ($effect['resource_key'] ?? '');

                if (! array_key_exists($resourceKey, $effects['production_flat'])) {
                    continue;
                }

                $flat = (float) ($effect['flat'] ?? 0);
                $percent = (float) ($effect['percent'] ?? 0);

                if ($type === 'production') {
                    $effects['production_flat'][$resourceKey] += $flat * $level;
                    $effects['production_percent'][$resourceKey] += $percent * $level;
                }

                if ($type === 'storage') {
                    $effects['storage_flat'][$resourceKey] += $flat * $level;
                }
            }
        }

        return $effects;
    }
}
