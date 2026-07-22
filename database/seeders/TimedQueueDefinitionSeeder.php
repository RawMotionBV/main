<?php

namespace Database\Seeders;

use App\Models\ResearchDefinition;
use App\Models\ShipDefinition;
use App\Models\ShipTemplate;
use Illuminate\Database\Seeder;

class TimedQueueDefinitionSeeder extends Seeder
{
    public function run(): void
    {
        $corvetteTemplate = ShipTemplate::query()->where('ship_class', 'Scout Corvette')->first();

        ShipDefinition::query()->updateOrCreate(
            ['key' => 'scout_corvette_mk2'],
            [
                'name' => 'Scout Corvette Mk II',
                'ship_class' => 'Scout Corvette Mk II',
                'max_health' => 90,
                'attack' => 14,
                'defense' => 10,
                'speed' => 95,
                'repair_cost_credits' => 210,
                'cost_json' => ['electricity' => 150, 'iron' => 60, 'iridium' => 30],
                'build_seconds' => 45,
                'prerequisite_research_ids' => [
                    ResearchDefinition::query()->where('key', 'advanced_hull')->value('id'),
                ],
                'ship_template_id' => $corvetteTemplate?->id,
                'is_active' => true,
            ],
        );
    }
}
