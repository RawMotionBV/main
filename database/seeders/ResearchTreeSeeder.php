<?php

namespace Database\Seeders;

use App\Models\ResearchCategory;
use App\Models\ResearchDefinition;
use Illuminate\Database\Seeder;

class ResearchTreeSeeder extends Seeder
{
    public function run(): void
    {
        $mining = ResearchCategory::query()->updateOrCreate(
            ['key' => 'mining'],
            [
                'name' => 'Mining',
                'description' => 'Surface and subsurface ore extraction technologies.',
                'sort_order' => 10,
                'is_active' => true,
            ],
        );

        $extraction = ResearchCategory::query()->updateOrCreate(
            ['key' => 'extraction'],
            [
                'name' => 'Extraction',
                'description' => 'Gas capture, refining and volatile handling.',
                'sort_order' => 20,
                'is_active' => true,
            ],
        );

        $energy = ResearchCategory::query()->updateOrCreate(
            ['key' => 'energy'],
            [
                'name' => 'Energy',
                'description' => 'Power generation and grid technologies (unlocked later in the season).',
                'sort_order' => 30,
                'is_active' => true,
            ],
        );

        $military = ResearchCategory::query()->updateOrCreate(
            ['key' => 'military'],
            [
                'name' => 'Military',
                'description' => 'Fleet and combat systems.',
                'sort_order' => 40,
                'is_active' => true,
            ],
        );

        $minerIron = $this->upsertResearch('miner_iron', [
            'title' => 'Miner Iron',
            'description' => 'Deploy automated iron harvesters on assigned worlds.',
            'research_category_id' => $mining->id,
            'cost_json' => ['iron' => 25, 'electricity' => 40],
            'build_seconds' => 45,
            'sort_order' => 10,
        ]);

        $minerIridium = $this->upsertResearch('miner_iridium', [
            'title' => 'Miner Iridium',
            'description' => 'Specialized iridium cutters for deep crust veins.',
            'research_category_id' => $mining->id,
            'cost_json' => ['iron' => 40, 'iridium' => 15, 'electricity' => 60],
            'build_seconds' => 60,
            'sort_order' => 20,
        ]);

        $minerUranium = $this->upsertResearch('miner_uranium', [
            'title' => 'Miner Uranium',
            'description' => 'Shielded uranium extraction with containment protocols.',
            'research_category_id' => $mining->id,
            'cost_json' => ['iron' => 50, 'uranium' => 10, 'electricity' => 80],
            'build_seconds' => 75,
            'sort_order' => 30,
        ]);

        $minerSulfur = $this->upsertResearch('miner_sulfur', [
            'title' => 'Miner Sulfur',
            'description' => 'Volcanic sulfur collection and processing.',
            'research_category_id' => $mining->id,
            'cost_json' => ['iron' => 45, 'sulfur' => 5, 'electricity' => 70],
            'build_seconds' => 70,
            'sort_order' => 40,
        ]);

        $drillGas = $this->upsertResearch('drill_gas', [
            'title' => 'Drill Gas',
            'description' => 'Atmospheric and subsurface gas drilling rigs.',
            'research_category_id' => $extraction->id,
            'cost_json' => ['iron' => 55, 'gas' => 10, 'electricity' => 90],
            'build_seconds' => 80,
            'sort_order' => 10,
        ]);

        $advancedIridium = $this->upsertResearch('advanced_miner_iridium', [
            'title' => 'Advanced Miner Iridium',
            'description' => 'High-yield iridium mining with reduced waste.',
            'research_category_id' => $mining->id,
            'cost_json' => ['iron' => 120, 'iridium' => 80, 'electricity' => 150],
            'build_seconds' => 120,
            'sort_order' => 25,
        ]);
        $advancedIridium->syncPrerequisites([$minerIridium->id]);

        $solarPanels = $this->upsertResearch('solar_panels', [
            'title' => 'Solar Panels',
            'description' => 'Orbital solar arrays — foundation for Electricity grid expansion.',
            'research_category_id' => $energy->id,
            'cost_json' => ['iron' => 100, 'iridium' => 60, 'electricity' => 200],
            'build_seconds' => 180,
            'sort_order' => 10,
            'effect_json' => [
                'type' => 'log',
                'message' => 'Solar panel schematics archived. Electricity systems can be expanded in future updates.',
            ],
        ]);
        $solarPanels->syncPrerequisites([$minerIron->id, $drillGas->id]);

        $basic = ResearchDefinition::query()->updateOrCreate(
            ['key' => 'basic_scanning'],
            [
                'title' => 'Basic scanning',
                'description' => 'Improves long-range sensor resolution for mining and patrol routes.',
                'research_category_id' => $military->id,
                'cost_json' => ['iron' => 40, 'iridium' => 20],
                'build_seconds' => 30,
                'sort_order' => 10,
                'is_active' => true,
            ],
        );
        $basic->syncPrerequisites([]);

        $advancedHull = ResearchDefinition::query()->updateOrCreate(
            ['key' => 'advanced_hull'],
            [
                'title' => 'Advanced hull alloys',
                'description' => 'Unlocks reinforced corvette production at the shipyard.',
                'research_category_id' => $military->id,
                'cost_json' => ['iron' => 80, 'iridium' => 40, 'gas' => 10],
                'build_seconds' => 60,
                'sort_order' => 20,
                'is_active' => true,
            ],
        );
        $advancedHull->syncPrerequisites([$basic->id]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertResearch(string $key, array $attributes): ResearchDefinition
    {
        $definition = ResearchDefinition::query()->updateOrCreate(
            ['key' => $key],
            array_merge([
                'is_active' => true,
                'effect_json' => ['type' => 'log'],
            ], $attributes),
        );
        if (! $definition->wasRecentlyCreated && ! isset($attributes['prerequisite_research_ids'])) {
            // keep existing prerequisites unless explicitly set elsewhere
        }

        return $definition;
    }
}
