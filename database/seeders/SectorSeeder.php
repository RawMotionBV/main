<?php

namespace Database\Seeders;

use App\Enums\SectorDangerLevel;
use App\Enums\SectorResourceFocus;
use App\Models\Sector;
use Illuminate\Database\Seeder;

class SectorSeeder extends Seeder
{
    public function run(): void
    {
        $sectors = [
            [
                'name' => 'Sol Prime',
                'slug' => 'sol-prime',
                'description' => 'The civilized core. Stable lanes, veteran shipyards, and the safest profit margins for new commanders.',
                'danger_level' => SectorDangerLevel::Low,
                'resource_focus' => SectorResourceFocus::Balanced,
                'min_commander_level' => 1,
                'is_starting_sector' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Outer Rift',
                'slug' => 'outer-rift',
                'description' => 'Thin nebula clouds hide volatile gas pockets. Scouts report rich isotopes—and intermittent sensor ghosts.',
                'danger_level' => SectorDangerLevel::Medium,
                'resource_focus' => SectorResourceFocus::Gas,
                'min_commander_level' => 1,
                'is_starting_sector' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Crystal Expanse',
                'slug' => 'crystal-expanse',
                'description' => 'Fractured lattice worlds glint across the void. Crystal yields are exceptional when harvest teams move quickly.',
                'danger_level' => SectorDangerLevel::Low,
                'resource_focus' => SectorResourceFocus::Crystal,
                'min_commander_level' => 1,
                'is_starting_sector' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Red Nebula',
                'slug' => 'red-nebula',
                'description' => 'Ion storms scour the beltways. Iron concentrations are dense, but convoy losses are common.',
                'danger_level' => SectorDangerLevel::High,
                'resource_focus' => SectorResourceFocus::Iron,
                'min_commander_level' => 2,
                'is_starting_sector' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Graveyard Belt',
                'slug' => 'graveyard-belt',
                'description' => 'Derelict hulks drift in a slow metal rain. Salvage teams thrive—if they avoid the unexploded ordnance.',
                'danger_level' => SectorDangerLevel::Medium,
                'resource_focus' => SectorResourceFocus::Iron,
                'min_commander_level' => 3,
                'is_starting_sector' => false,
                'is_active' => true,
            ],
        ];

        foreach ($sectors as $sector) {
            Sector::query()->updateOrCreate(
                ['slug' => $sector['slug']],
                $sector,
            );
        }

        Sector::query()
            ->where('is_starting_sector', true)
            ->whereNot('slug', 'sol-prime')
            ->update(['is_starting_sector' => false]);
    }
}
