<?php

namespace App\Services\AdminSimulation;

final class SimulationPresets
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        $starter = config('galactic.starter_resources', []);

        return [
            'early_game' => [
                'label' => 'Early game commander',
                'commander_level' => 1,
                'credits' => $starter['credits'] ?? 800,
                'iron' => $starter['iron'] ?? 200,
                'crystal' => $starter['crystal'] ?? 100,
                'gas' => $starter['gas'] ?? 50,
                'mission_time_percent' => 35,
                'mining_time_percent' => 55,
                'mine_key' => 'iron_drone',
                'ship_build_duration_minutes' => 180,
            ],
            'mid_game' => [
                'label' => 'Mid game commander',
                'commander_level' => 8,
                'credits' => 2500,
                'iron' => 800,
                'crystal' => 400,
                'gas' => 200,
                'mission_time_percent' => 50,
                'mining_time_percent' => 40,
                'mine_key' => 'crystal_rig',
                'ship_build_duration_minutes' => 360,
            ],
            'late_game' => [
                'label' => 'Late game commander',
                'commander_level' => 18,
                'credits' => 12000,
                'iron' => 3000,
                'crystal' => 2000,
                'gas' => 900,
                'mission_time_percent' => 60,
                'mining_time_percent' => 30,
                'mine_key' => 'gas_scan',
                'ship_build_duration_minutes' => 720,
            ],
            'mission_runner' => [
                'label' => 'Aggressive mission runner',
                'commander_level' => 6,
                'mission_time_percent' => 85,
                'mining_time_percent' => 10,
            ],
            'mining_focus' => [
                'label' => 'Mining-focused build',
                'commander_level' => 5,
                'mission_time_percent' => 15,
                'mining_time_percent' => 80,
                'mine_key' => 'iron_drone',
            ],
            'conservative' => [
                'label' => 'Conservative economy growth',
                'commander_level' => 3,
                'mission_time_percent' => 30,
                'mining_time_percent' => 30,
                'mission_reward_multiplier' => 0.9,
                'mine_output_multiplier' => 0.95,
            ],
            'round_baseline' => [
                'label' => '4-week round baseline',
                'horizon_minutes' => 40320,
                'commander_level' => 4,
                'mission_time_percent' => 45,
                'mining_time_percent' => 45,
            ],
            'baseline_compare' => [
                'label' => 'Current DB values (compare reference)',
                'mission_reward_multiplier' => 1,
                'mine_output_multiplier' => 1,
                'mine_cooldown_multiplier' => 1,
                'build_speed_multiplier' => 1,
                'research_speed_multiplier' => 1,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function mergeIntoRequest(string $presetKey, array $requestData): array
    {
        $presets = self::all();
        $preset = $presets[$presetKey] ?? [];

        return array_merge($requestData, array_diff_key($preset, ['label' => true]), ['preset' => $presetKey]);
    }
}
