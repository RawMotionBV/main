<?php

namespace App\Services\Balance;

/**
 * Authoritative registry of tunable balance keys (defaults from config/galactic.php).
 *
 * @phpstan-type FieldDef array{
 *     label: string,
 *     group: string,
 *     type: 'integer'|'float'|'boolean'|'json'|'string_list',
 *     min?: float|int,
 *     max?: float|int,
 *     default: mixed,
 *     combat_snapshot?: bool,
 * }
 */
final class BalanceCatalog
{
    /**
     * @return array<string, FieldDef>
     */
    public function definitions(): array
    {
        $defs = [];

        $add = function (
            string $key,
            string $label,
            string $group,
            string $type,
            mixed $default,
            ?float $min = null,
            ?float $max = null,
            bool $combatSnapshot = false,
        ) use (&$defs): void {
            $defs[$key] = [
                'label' => $label,
                'group' => $group,
                'type' => $type,
                'default' => $default,
                'combat_snapshot' => $combatSnapshot,
            ];
            if ($min !== null) {
                $defs[$key]['min'] = $min;
            }
            if ($max !== null) {
                $defs[$key]['max'] = $max;
            }
        };

        // Legacy assault timing & loot (planet assault flow)
        $add('combat.attack_duration_minutes', __('Attack duration (minutes)'), 'assault_timing', 'integer', 240, 5, 10_080, true);
        $add('combat.defense_window_minutes', __('Defense window (minutes)'), 'assault_timing', 'integer', 120, 1, 4_320, true);
        $add('combat.defense_stop_threshold_ratio', __('Defense stop threshold ratio'), 'assault_timing', 'float', 1.0, 0.5, 3.0, true);
        $add('combat.loot_power_ratio_denominator', __('Loot power ratio denominator'), 'assault_loot', 'float', 1.25, 0.5, 5.0, true);
        $add('loot.enabled_resources', __('Loot-enabled resources'), 'assault_loot', 'string_list', \App\Support\ResourceMap::keys(), combatSnapshot: true);
        $add('loot.max_percent_per_resource', __('Max loot percent per resource'), 'assault_loot', 'float', 25, 1, 100, true);
        $add('loot.min_winner_margin', __('Minimum winner margin'), 'assault_loot', 'float', 0.08, 0.0, 1.0, true);

        // Planet resource economy (shared with resource admin)
        $add('economy.starting_electricity', __('Starting electricity (legacy)'), 'economy', 'integer', 500, 0, 1_000_000);
        $add('economy.planet_base_rates_per_hour', __('Planet base rates / hour'), 'economy', 'json', [], min: 0);
        $add('economy.planet_base_caps', __('Planet storage caps'), 'economy', 'json', [], min: 0);

        $marketDefaults = [
            'iron' => 2.0,
            'iridium' => 4.0,
            'uranium' => 5.0,
            'sulfur' => 3.0,
            'gas' => 3.0,
            'electricity' => 1.0,
        ];
        $add('market.spread_percent', __('Market spread %'), 'market', 'float', 10, 0, 50);
        $add('market.enabled_resources', __('Market resources'), 'market', 'string_list', \App\Support\ResourceMap::keys());
        $add('market.base_values', __('Market base values'), 'market', 'json', $marketDefaults);

        $add('planet_slot_defaults', __('Planet building slot defaults'), 'economy', 'json', ['unlocked' => 4, 'locked' => 2]);

        // Encounter combat (legacy sector encounters)
        $add('combat.cooldown_minutes', __('Encounter cooldown (minutes)'), 'encounters', 'integer', (int) config('galactic.combat.cooldown_minutes', 8), 0, 240);
        $add('combat.min_fleet_power', __('Encounter min fleet power'), 'encounters', 'integer', (int) config('galactic.combat.min_fleet_power', 40), 1, 10_000);
        $add('combat.variance_min', __('Encounter roll variance min'), 'encounters', 'float', (float) config('galactic.combat.variance_min', 0.88), 0.1, 2.0);
        $add('combat.variance_max', __('Encounter roll variance max'), 'encounters', 'float', (float) config('galactic.combat.variance_max', 1.12), 0.1, 3.0);
        $add('combat.victory_ratio', __('Encounter victory ratio'), 'encounters', 'float', (float) config('galactic.combat.victory_ratio', 1.08), 1.0, 3.0);
        $add('combat.escape_ratio', __('Encounter escape ratio'), 'encounters', 'float', (float) config('galactic.combat.escape_ratio', 0.82), 0.1, 1.5);
        $add('combat.damage_victory_percent', __('Encounter damage on victory %'), 'encounters', 'integer', (int) config('galactic.combat.damage_victory_percent', 8), 0, 100);
        $add('combat.damage_escape_percent', __('Encounter damage on escape %'), 'encounters', 'integer', (int) config('galactic.combat.damage_escape_percent', 22), 0, 100);
        $add('combat.damage_defeat_percent', __('Encounter damage on defeat %'), 'encounters', 'integer', (int) config('galactic.combat.damage_defeat_percent', 35), 0, 100);

        // Round war / fleet strike
        $fs = config('galactic.war.fleet_strike', []);
        $add('war.fleet_strike.engagement_seconds', __('Fleet strike engagement (seconds)'), 'fleet_strike', 'integer', (int) ($fs['engagement_seconds'] ?? 30), 0, 3_600, true);
        $add('war.fleet_strike.victory_ratio', __('Fleet strike victory ratio'), 'fleet_strike', 'float', (float) ($fs['victory_ratio'] ?? 1.02), 1.0, 3.0, true);
        $add('war.fleet_strike.draw_band', __('Fleet strike draw band'), 'fleet_strike', 'float', (float) ($fs['draw_band'] ?? 0.03), 0.0, 1.0, true);
        $add('war.fleet_strike.planet_damage_on_win', __('Planet damage on win'), 'fleet_strike', 'integer', (int) ($fs['planet_damage_on_win'] ?? 8), 0, 100, true);
        $add('war.fleet_strike.planet_damage_on_draw', __('Planet damage on draw'), 'fleet_strike', 'integer', (int) ($fs['planet_damage_on_draw'] ?? 3), 0, 100, true);
        $add('war.fleet_strike.loot_enabled', __('Fleet strike loot enabled'), 'fleet_strike', 'boolean', (bool) ($fs['loot_enabled'] ?? true), combatSnapshot: true);
        $add('war.fleet_strike.loot_wallet_percent', __('Fleet strike loot wallet %'), 'fleet_strike', 'float', (float) ($fs['loot_wallet_percent'] ?? 0.05), 0.0, 1.0, true);
        $add('war.fleet_strike.loot_caps', __('Fleet strike loot caps'), 'fleet_strike', 'json', $fs['loot_caps'] ?? [], combatSnapshot: true);
        $add('war.fleet_strike.loss_fractions', __('Fleet strike loss fractions'), 'fleet_strike', 'json', $fs['loss_fractions'] ?? [], combatSnapshot: true);

        $wb = config('galactic.war.battle', []);
        $add('war.battle.min_fleet_power', __('War battle min fleet power'), 'war_battle', 'integer', (int) ($wb['min_fleet_power'] ?? 30), 1, 10_000, true);
        $add('war.battle.variance_min', __('War battle roll variance min'), 'war_battle', 'float', (float) ($wb['variance_min'] ?? 0.95), 0.1, 2.0, true);
        $add('war.battle.variance_max', __('War battle roll variance max'), 'war_battle', 'float', (float) ($wb['variance_max'] ?? 1.05), 0.1, 3.0, true);
        $add('war.battle.victory_ratio', __('War battle victory ratio'), 'war_battle', 'float', (float) ($wb['victory_ratio'] ?? 1.02), 1.0, 3.0, true);
        $add('war.battle.deterministic', __('War battle deterministic rolls'), 'war_battle', 'boolean', (bool) ($wb['deterministic'] ?? false), combatSnapshot: true);
        $add('war.battle.win_points', __('Battle win points'), 'war_battle', 'integer', (int) ($wb['win_points'] ?? 50), -500, 500, true);
        $add('war.battle.loss_points', __('Battle loss points'), 'war_battle', 'integer', (int) ($wb['loss_points'] ?? -15), -500, 500, true);
        $add('war.battle.support_win_points', __('Support win points'), 'war_battle', 'integer', (int) ($wb['support_win_points'] ?? 25), -500, 500, true);
        $add('war.battle.support_loss_points', __('Support loss points'), 'war_battle', 'integer', (int) ($wb['support_loss_points'] ?? -8), -500, 500, true);

        $add('war.travel.base_minutes', __('War travel base (minutes)'), 'travel', 'float', (float) config('galactic.war.travel.base_minutes', 20), 1, 1_440, true);
        $add('war.travel.return_duration_multiplier', __('Return leg duration multiplier'), 'travel', 'float', 0.85, 0.1, 2.0, true);

        $sup = config('galactic.war.fleet_support', []);
        $add('war.fleet_support.min_fleet_power', __('Support min fleet power'), 'fleet_support', 'integer', (int) ($sup['min_fleet_power'] ?? 20), 1, 10_000, true);
        $add('war.fleet_support.interception_power_ratio', __('Interception power ratio'), 'fleet_support', 'float', (float) ($sup['interception_power_ratio'] ?? 0.85), 0.1, 3.0, true);
        $add('war.fleet_support.interception_attacker_loss', __('Interception attacker loss fraction'), 'fleet_support', 'float', (float) ($sup['interception_attacker_loss'] ?? 0.25), 0.0, 1.0, true);
        $add('war.fleet_support.interception_interceptor_loss', __('Interception interceptor loss fraction'), 'fleet_support', 'float', (float) ($sup['interception_interceptor_loss'] ?? 0.15), 0.0, 1.0, true);
        $add('war.fleet_support.interception_force_retreat_on_dominance', __('Force retreat on interception dominance'), 'fleet_support', 'boolean', (bool) ($sup['interception_force_retreat_on_dominance'] ?? true), combatSnapshot: true);

        $pd = config('planet_defense.combat', []);
        $ldf = config('planet_defense.layer_damage_fraction', []);
        $add('war.planet_defense.shield_absorb_multiplier', __('Shield absorb multiplier'), 'planet_defense', 'float', (float) ($pd['shield_absorb_multiplier'] ?? 1.0), 0.1, 3.0, true);
        $add('war.planet_defense.laser_retaliation_per_100_power', __('Laser retaliation per 100 defense power'), 'planet_defense', 'float', (float) ($pd['laser_retaliation_per_100_power'] ?? 0.015), 0.0, 1.0, true);
        $add('war.planet_defense.laser_retaliation_cap_fraction', __('Laser retaliation max hull loss fraction'), 'planet_defense', 'float', (float) ($pd['laser_retaliation_cap_fraction'] ?? 0.35), 0.0, 1.0, true);
        $add('war.planet_defense.laser_retaliation_on_attacker_win', __('Laser retaliation scale on attacker win'), 'planet_defense', 'float', (float) ($pd['laser_retaliation_on_attacker_win'] ?? 0.04), 0.0, 2.0, true);
        $add('war.planet_defense.laser_retaliation_on_draw', __('Laser retaliation scale on draw'), 'planet_defense', 'float', (float) ($pd['laser_retaliation_on_draw'] ?? 0.08), 0.0, 2.0, true);
        $add('war.planet_defense.laser_retaliation_on_defender_win', __('Laser retaliation scale on defender win'), 'planet_defense', 'float', (float) ($pd['laser_retaliation_on_defender_win'] ?? 0.12), 0.0, 2.0, true);
        $add('war.planet_defense.layer_damage_attacker_win', __('Defense structure wear on attacker win'), 'planet_defense', 'float', (float) ($ldf['attacker_win'] ?? 0.45), 0.0, 1.0, true);
        $add('war.planet_defense.layer_damage_attacker_loss', __('Defense structure wear on attacker loss'), 'planet_defense', 'float', (float) ($ldf['attacker_loss'] ?? 0.15), 0.0, 1.0, true);
        $add('war.planet_defense.layer_damage_draw', __('Defense structure wear on draw'), 'planet_defense', 'float', (float) ($ldf['draw'] ?? 0.25), 0.0, 1.0, true);

        // Production / research speed multipliers (game_settings legacy)
        $add('balance.build_speed_multiplier', __('Build speed multiplier'), 'production', 'float', 1.0, 0.1, 10.0);
        $add('balance.research_speed_multiplier', __('Research speed multiplier'), 'production', 'float', 1.0, 0.1, 10.0);
        $add('balance.mission_reward_multiplier', __('Mission reward multiplier'), 'production', 'float', 1.0, 0.1, 10.0);
        $add('balance.mine_output_multiplier', __('Mine output multiplier'), 'production', 'float', 1.0, 0.1, 10.0);
        $add('balance.mine_cooldown_multiplier', __('Mine cooldown multiplier'), 'production', 'float', 1.0, 0.1, 10.0);

        // Fix economy defaults from GameBalanceService
        $defs['economy.planet_base_rates_per_hour']['default'] = [
            'iron' => 120,
            'iridium' => 75,
            'uranium' => 40,
            'sulfur' => 35,
            'gas' => 60,
            'electricity' => 240,
        ];
        $defs['economy.planet_base_caps']['default'] = [
            'iron' => 2500,
            'iridium' => 1500,
            'uranium' => 800,
            'sulfur' => 800,
            'gas' => 1200,
            'electricity' => 5000,
        ];

        return $defs;
    }

    /**
     * @return list<string>
     */
    public function combatSnapshotKeys(): array
    {
        $keys = [];
        foreach ($this->definitions() as $key => $def) {
            if (! empty($def['combat_snapshot'])) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->definitions());
    }

    /**
     * @return FieldDef|null
     */
    public function field(string $key): ?array
    {
        return $this->definitions()[$key] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultValues(): array
    {
        $out = [];
        foreach ($this->definitions() as $key => $def) {
            $out[$key] = $def['default'];
        }

        return $out;
    }
}
