<?php

namespace Database\Seeders;

use App\Enums\SectorDangerLevel;
use App\Models\Encounter;
use Illuminate\Database\Seeder;

class EncounterSeeder extends Seeder
{
    public function run(): void
    {
        $encounters = [
            [
                'title' => 'Pirate Ambush',
                'slug' => 'pirate-ambush',
                'description' => 'Fast cutters drop out of phase space demanding tribute and cargo.',
                'encounter_type' => 'pirate',
                'danger_level' => SectorDangerLevel::Low,
                'enemy_power_base' => 95,
                'reward_credits' => 90,
                'reward_iron' => 40,
                'reward_crystal' => 10,
                'reward_gas' => 0,
                'penalty_credits' => 35,
            ],
            [
                'title' => 'Rogue Drone Swarm',
                'slug' => 'rogue-drone-swarm',
                'description' => 'Autonomous hunter-killers with corrupted IFF tags block the lane.',
                'encounter_type' => 'drone',
                'danger_level' => SectorDangerLevel::Medium,
                'enemy_power_base' => 130,
                'reward_credits' => 70,
                'reward_iron' => 25,
                'reward_crystal' => 35,
                'reward_gas' => 5,
                'penalty_credits' => 45,
            ],
            [
                'title' => 'Smuggler Intercept',
                'slug' => 'smuggler-intercept',
                'description' => 'A cloaked runner misidentifies your fleet and opens fire to protect its route.',
                'encounter_type' => 'smuggler',
                'danger_level' => SectorDangerLevel::Medium,
                'enemy_power_base' => 115,
                'reward_credits' => 110,
                'reward_iron' => 20,
                'reward_crystal' => 15,
                'reward_gas' => 15,
                'penalty_credits' => 40,
            ],
            [
                'title' => 'Nebula Raiders',
                'slug' => 'nebula-raiders',
                'description' => 'Ion-charged raiders strike from sensor shadow inside a volatile nebula fringe.',
                'encounter_type' => 'raider',
                'danger_level' => SectorDangerLevel::High,
                'enemy_power_base' => 165,
                'reward_credits' => 140,
                'reward_iron' => 55,
                'reward_crystal' => 25,
                'reward_gas' => 10,
                'penalty_credits' => 60,
            ],
            [
                'title' => 'Derelict Defense Grid',
                'slug' => 'derelict-defense-grid',
                'description' => 'Ancient automated batteries wake when your fleet crosses a forgotten perimeter.',
                'encounter_type' => 'defense_grid',
                'danger_level' => SectorDangerLevel::High,
                'enemy_power_base' => 180,
                'reward_credits' => 60,
                'reward_iron' => 80,
                'reward_crystal' => 40,
                'reward_gas' => 0,
                'penalty_credits' => 55,
            ],
        ];

        foreach ($encounters as $encounter) {
            Encounter::query()->updateOrCreate(
                ['slug' => $encounter['slug']],
                [...$encounter, 'is_active' => true],
            );
        }
    }
}
