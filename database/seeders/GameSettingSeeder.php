<?php

namespace Database\Seeders;

use App\Models\GameSetting;
use Illuminate\Database\Seeder;

class GameSettingSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            ['missions.max_active_runs', 'missions', 'Max active missions', 'integer', 1],
            ['missions.post_resolve_cooldown_minutes', 'missions', 'Post-resolve mission cooldown (min)', 'integer', 3],
            ['mining.experience_per_action', 'mining', 'XP per mining action', 'integer', 8],
            ['progression.experience_per_level', 'progression', 'XP required per level', 'integer', 100],
            ['progression.experience_per_mission_success', 'progression', 'XP mission success', 'integer', 45],
            ['progression.experience_per_mission_failure', 'progression', 'XP mission failure', 'integer', 12],
            ['sectors.travel_cooldown_minutes', 'sectors', 'Sector travel cooldown (min)', 'integer', 5],
            ['sectors.mining_focus_bonus_percent', 'sectors', 'Mining focus bonus %', 'integer', 25],
            ['diplomacy.cooldown_minutes', 'diplomacy', 'Diplomacy action cooldown (min)', 'integer', 10],
            ['combat.cooldown_minutes', 'combat', 'Combat cooldown (min)', 'integer', 8],
            ['combat.min_fleet_power', 'combat', 'Minimum fleet power to engage', 'integer', 40],
            ['world_events.tick_assign_chance_percent', 'world_events', 'Tick assign chance %', 'integer', 4],
            ['world_events.min_hours_between', 'world_events', 'Min hours between events', 'integer', 8],
            ['world_events.max_active_per_player', 'world_events', 'Max active events per player', 'integer', 2],
            ['rounds.default_duration_weeks', 'rounds', 'Default round length (weeks)', 'integer', 4],
            ['balance.mission_reward_multiplier', 'balance', 'Mission reward multiplier (planned)', 'float', 1.0],
            ['balance.mine_output_multiplier', 'balance', 'Mine output multiplier (planned)', 'float', 1.0],
            ['balance.mine_cooldown_multiplier', 'balance', 'Mine cooldown multiplier (planned)', 'float', 1.0],
            ['balance.build_speed_multiplier', 'balance', 'Build speed multiplier (planned)', 'float', 1.0],
            ['balance.research_speed_multiplier', 'balance', 'Research speed multiplier (planned)', 'float', 1.0],
            ['game_tick.enabled', 'systems', 'Game tick enabled', 'boolean', true],
            ['game_tick.auto_resolve_missions', 'systems', 'Auto-resolve missions on tick', 'boolean', true],
            ['queues.active_cancel_refund_percent', 'queues', 'Refund % when cancelling active queue item', 'integer', 0],
        ];

        foreach ($definitions as [$key, $group, $label, $type, $value]) {
            GameSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'group' => $group,
                    'label' => $label,
                    'description' => null,
                    'value_type' => $type,
                    'value' => ['v' => $value],
                ]
            );
        }
    }
}
