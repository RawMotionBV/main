<?php

namespace Database\Seeders;

use App\Services\Defense\DefenseBuildingCatalog;
use Illuminate\Database\Seeder;

class DefenseBuildingDefinitionsSeeder extends Seeder
{
    public function run(): void
    {
        app(DefenseBuildingCatalog::class)->syncToDatabase();
    }
}
