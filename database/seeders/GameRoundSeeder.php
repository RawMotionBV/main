<?php

namespace Database\Seeders;

use App\Models\GameRound;
use Illuminate\Database\Seeder;

class GameRoundSeeder extends Seeder
{
    public function run(): void
    {
        if (GameRound::query()->exists()) {
            return;
        }

        $start = now()->startOfDay();
        $round = new GameRound([
            'sequence' => 1,
            'name' => 'Season 1',
            'start_at' => $start,
            'duration_weeks' => 4,
            'status' => 'active',
            'is_active' => true,
            'notes' => 'Default 4-week round seeded from admin setup.',
        ]);
        $round->syncEndFromDuration();
        $round->save();
    }
}
