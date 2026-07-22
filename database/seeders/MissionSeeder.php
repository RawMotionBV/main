<?php

namespace Database\Seeders;

use App\Enums\MissionRiskLevel;
use App\Models\Mission;
use App\Support\GameBalance;
use Illuminate\Database\Seeder;

class MissionSeeder extends Seeder
{
    /**
     * Seed the shared mission catalog (not tied to a user).
     */
    public function run(): void
    {
        $catalog = [
            [
                'title' => 'Asteroid belt survey',
                'description' => 'Send probes through the inner belt. Low contact risk, modest ore signatures.',
                'duration_minutes' => 15,
                'risk_level' => MissionRiskLevel::Low,
            ],
            [
                'title' => 'Crystal ridge extraction',
                'description' => 'Surface teams harvest exposed crystal formations before rival claim jumpers arrive.',
                'duration_minutes' => 45,
                'risk_level' => MissionRiskLevel::Medium,
            ],
            [
                'title' => 'Gas giant skimming run',
                'description' => 'Atmospheric collectors skim volatile isotopes. Equipment stress and navigation hazards are high.',
                'duration_minutes' => 90,
                'risk_level' => MissionRiskLevel::High,
            ],
            [
                'title' => 'Debris field salvage',
                'description' => 'Recover alloys and intact components from a derelict convoy drift zone. Watch for unstable reactor cores.',
                'duration_minutes' => 30,
                'risk_level' => MissionRiskLevel::Low,
            ],
            [
                'title' => 'Relay beacon deployment',
                'description' => 'Establish a subspace relay at the frontier marker to extend fleet command range into adjacent sectors.',
                'duration_minutes' => 60,
                'risk_level' => MissionRiskLevel::Medium,
            ],
        ];

        foreach ($catalog as $entry) {
            $rewards = GameBalance::suggestedMissionRewards(
                $entry['duration_minutes'],
                $entry['risk_level'],
            );

            Mission::query()->updateOrCreate(
                ['title' => $entry['title']],
                [
                    ...$entry,
                    ...$rewards,
                    'is_active' => true,
                ],
            );
        }
    }
}
