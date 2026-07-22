<?php

namespace Database\Seeders;

use App\Services\Balance\GameBalanceService;
use Illuminate\Database\Seeder;

class GameBalanceSettingsSeeder extends Seeder
{
    public function run(): void
    {
        app(GameBalanceService::class)->ensureDefaults();
    }
}
