<?php

namespace Database\Seeders;

use App\Services\Research\DefenseTechTreeSyncService;
use Illuminate\Database\Seeder;

class DefenseResearchTreeSeeder extends Seeder
{
    public function run(): void
    {
        app(DefenseTechTreeSyncService::class)->sync();
    }
}
