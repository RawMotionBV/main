<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class AdminContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            MiningActionSeeder::class,
            GameSettingSeeder::class,
            GameRoundSeeder::class,
            ShipTemplateSeeder::class,
        ]);
    }
}
