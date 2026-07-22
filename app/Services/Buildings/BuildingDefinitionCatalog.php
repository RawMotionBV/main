<?php

namespace App\Services\Buildings;

use App\Models\BuildingDefinition;
use Illuminate\Validation\ValidationException;

class BuildingDefinitionCatalog
{
    /**
     * @return array<string, int>
     */
    public function costForLevel(BuildingDefinition $definition, int $level): array
    {
        $levelKey = (string) $level;
        $costJson = $definition->cost_json ?? [];

        if (isset($costJson['levels'][$levelKey]) && is_array($costJson['levels'][$levelKey])) {
            return $this->normalizeCosts($costJson['levels'][$levelKey]);
        }

        if (isset($costJson[$levelKey]) && is_array($costJson[$levelKey])) {
            return $this->normalizeCosts($costJson[$levelKey]);
        }

        if (isset($costJson['base']) && is_array($costJson['base'])) {
            $multiplier = (float) ($costJson['level_multiplier'] ?? 1.5);
            $base = $this->normalizeCosts($costJson['base']);
            $scaled = [];
            foreach ($base as $resource => $amount) {
                $scaled[$resource] = (int) ceil($amount * ($multiplier ** ($level - 1)));
            }

            return $scaled;
        }

        throw ValidationException::withMessages([
            'level' => __('No cost defined for level :level of :building.', [
                'level' => $level,
                'building' => $definition->name,
            ]),
        ]);
    }

    public function buildSecondsForLevel(BuildingDefinition $definition, int $level): int
    {
        $levelKey = (string) $level;
        $seconds = $definition->build_seconds ?? [];

        if (isset($seconds[$levelKey])) {
            return max(1, (int) $seconds[$levelKey]);
        }

        if (isset($seconds['base'])) {
            $multiplier = (float) ($seconds['level_multiplier'] ?? 1.25);
            $base = max(1, (int) $seconds['base']);

            return (int) ceil($base * ($multiplier ** ($level - 1)));
        }

        throw ValidationException::withMessages([
            'level' => __('No build duration defined for level :level of :building.', [
                'level' => $level,
                'building' => $definition->name,
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, int>
     */
    private function normalizeCosts(array $raw): array
    {
        return \App\Support\ResourceMap::normalizeAmounts($raw);
    }
}
