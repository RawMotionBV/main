<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\PlayerSetupService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SectorSeeder::class,
            FactionSeeder::class,
            MissionSeeder::class,
            EncounterSeeder::class,
            WorldEventSeeder::class,
            MiningActionSeeder::class,
            GameSettingSeeder::class,
            GameRoundSeeder::class,
            ShipTemplateSeeder::class,
            ResearchTreeSeeder::class,
            DefenseResearchTreeSeeder::class,
            DefenseBuildingDefinitionsSeeder::class,
            ResourceSiloBuildingSeeder::class,
            TimedQueueDefinitionSeeder::class,
            RolesAndPermissionsSeeder::class,
        ]);

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        app(PlayerSetupService::class)->setup($user);
    }
}
