<?php

namespace Database\Seeders;

use App\Models\BuildingDefinition;
use App\Support\ResourceMap;
use Illuminate\Database\Seeder;

/**
 * Seeds the single Resource Silo building that expands per-resource storage caps.
 * Admin may retune costs/times/effects via building definitions; this seeder is idempotent.
 */
class ResourceSiloBuildingSeeder extends Seeder
{
    public const KEY = 'resource_silo';

    public function run(): void
    {
        BuildingDefinition::query()->updateOrCreate(
            ['key' => self::KEY],
            [
                'name' => 'Resource Silo',
                'description' => 'Expands planetary storage for all six resources. Excess production and rewards are lost when stores are full.',
                'max_level' => 10,
                'cost_json' => [
                    'base' => [
                        ResourceMap::IRON => 220,
                        ResourceMap::IRIDIUM => 60,
                        ResourceMap::ELECTRICITY => 140,
                    ],
                    'level_multiplier' => 1.45,
                ],
                'build_seconds' => [
                    'base' => 180,
                    'level_multiplier' => 1.2,
                ],
                'prerequisites' => [],
                'effects_json' => [
                    [
                        'effect_type' => 'storage',
                        'resource_key' => '*',
                        'flat' => 500,
                        'percent' => 0,
                    ],
                ],
                'is_active' => true,
                'sort_order' => 5,
            ]
        );
    }
}
