<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Starter economy (new commanders)
    |--------------------------------------------------------------------------
    */
    'starter_resources' => [
        'iron' => 200,
        'iridium' => 80,
        'uranium' => 60,
        'sulfur' => 50,
        'gas' => 50,
        'electricity' => 800,
    ],

    'starter_ship_repairs' => [
        'Scout Corvette' => 200,
        'Strike Fighter' => 280,
        'Industrial Hauler' => 220,
    ],

    /*
    |--------------------------------------------------------------------------
    | Mining — one shared cooldown timestamp on the profile (simplest anti-spam)
    |--------------------------------------------------------------------------
    */
    'mining' => [
        'actions' => [
            'iron_drone' => [
                'title' => 'Deploy mining drones',
                'detail' => 'Sector 7-A · +35 Iron, +15 Electricity',
                'cooldown_minutes' => 6,
                'rewards' => ['iron' => 35, 'electricity' => 15],
                'costs' => [],
            ],
            'iridium_rig' => [
                'title' => 'Run iridium rig',
                'detail' => 'Requires 40 Iron, 25 Electricity · +18 Iridium',
                'cooldown_minutes' => 8,
                'rewards' => ['iridium' => 18],
                'costs' => ['iron' => 40, 'electricity' => 25],
            ],
            'gas_scan' => [
                'title' => 'Deep-core gas scan',
                'detail' => 'Requires 30 Electricity · +14 Gas, +5 Iridium',
                'cooldown_minutes' => 10,
                'rewards' => ['gas' => 14, 'iridium' => 5],
                'costs' => ['electricity' => 30],
            ],
        ],
        'experience_per_action' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Progression
    |--------------------------------------------------------------------------
    */
    'progression' => [
        'experience_per_mission_success' => 45,
        'experience_per_mission_failure' => 12,
        'experience_per_level' => 100,
        'successful_missions_per_day' => 2,
        'credit_bonus_percent_per_level' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Missions
    |--------------------------------------------------------------------------
    */
    'missions' => [
        'max_active_runs' => 1,
        'post_resolve_cooldown_minutes' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sectors & travel
    |--------------------------------------------------------------------------
    */
    'sectors' => [
        'travel_cooldown_minutes' => 5,
        'mining_focus_bonus_percent' => 25,
        'mining_balanced_bonus_percent' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Diplomacy & factions
    |--------------------------------------------------------------------------
    */
    'diplomacy' => [
        'reputation_min' => -100,
        'reputation_max' => 100,
        'default_reputation' => 0,
        'playable_faction_slug' => 'terran-vanguard',
        'playable_starting_bonus' => 25,
        'cooldown_minutes' => 10,
        'stance_thresholds' => [
            'hostile_max' => -50,
            'unfriendly_max' => -10,
            'friendly_min' => 25,
            'allied_min' => 60,
        ],
        'mission_success_reputation' => 8,
        'mission_failure_reputation' => -5,
        'actions' => [
            'send_tribute' => [
                'label' => 'Send tribute',
                'detail' => '75 CR · +12 reputation',
                'cost_credits' => 75,
                'reputation_gain' => 12,
                'log_title' => 'Tribute delivered',
                'log_body' => '%s received a tribute shipment worth %d CR. Relations improved by +%d.',
                'block_on_playable_faction' => true,
            ],
            'goodwill_package' => [
                'label' => 'Goodwill package',
                'detail' => '40 CR · +8 reputation',
                'cost_credits' => 40,
                'reputation_gain' => 8,
                'log_title' => 'Goodwill sent',
                'log_body' => 'A goodwill package reached %s. Relations improved by +%d.',
                'block_on_playable_faction' => true,
            ],
            'open_channel' => [
                'label' => 'Open diplomatic channel',
                'detail' => 'No cost · +10 reputation (early contact)',
                'cost_credits' => 0,
                'reputation_gain' => 10,
                'requires_max_reputation' => 15,
                'log_title' => 'Channel opened',
                'log_body' => 'A direct diplomatic channel with %s is now active. Relations improved by +%d.',
                'block_on_playable_faction' => true,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Combat & encounters
    |--------------------------------------------------------------------------
    */
    'combat' => [
        'cooldown_minutes' => 8,
        'min_fleet_power' => 40,
        'variance_min' => 0.88,
        'variance_max' => 1.12,
        'victory_ratio' => 1.08,
        'escape_ratio' => 0.82,
        'damage_victory_percent' => 8,
        'damage_escape_percent' => 22,
        'damage_defeat_percent' => 35,
    ],

    /*
    |--------------------------------------------------------------------------
    | Player war, scoring & leaderboards (round-based)
    |--------------------------------------------------------------------------
    |
    | Attack research keys ground_rockets + ground_lasers stack additive % on
    | attack power only. Defense uses ground_shields when present.
    |
    | Player points: base (level + credits) at ensure-time, then ONLY
    | PlayerRoundScoreService::applyDelta for changes (battles, admin, etc.).
    |
    */
    'war' => [
        'planet_max_players' => 20,
        'scoring' => [
            'default_ship_loss_points' => 20,
            'points_per_level' => 0,
            'credits_divisor' => 100,
            'credits_cap' => 500,
        ],
        'battle' => [
            'win_points' => 50,
            'loss_points' => -15,
            'support_win_points' => 25,
            'support_loss_points' => -8,
            'variance_min' => 0.95,
            'variance_max' => 1.05,
            'victory_ratio' => 1.02,
            'deterministic' => false,
            'min_fleet_power' => 30,
        ],
        'research' => [
            'ground_rockets' => ['attack_percent_per_level' => 5],
            'ground_lasers' => ['attack_percent_per_level' => 3],
            'ground_shields' => ['defense_percent_per_level' => 4],
        ],
        'travel' => [
            'base_minutes' => 20,
        ],
        'fleet_strike' => [
            'engagement_seconds' => 30,
            'victory_ratio' => 1.02,
            'draw_band' => 0.03,
            'planet_damage_on_win' => 8,
            'planet_damage_on_draw' => 3,
            'loot_enabled' => true,
            'loot_wallet_percent' => 0.05,
            'loot_caps' => [
                'iron' => 500,
                'electricity' => 500,
                'iridium' => 250,
                'gas' => 250,
                'credits' => 200,
            ],
            'loss_fractions' => [
                'attacker_on_win' => 0.12,
                'defender_on_loss' => 0.35,
                'attacker_on_loss' => 0.55,
                'defender_on_win' => 0.15,
                'attacker_on_draw' => 0.25,
                'defender_on_draw' => 0.25,
            ],
        ],
        'fleet_support' => [
            'min_fleet_power' => 20,
            'interception_power_ratio' => 0.85,
            'interception_attacker_loss' => 0.25,
            'interception_interceptor_loss' => 0.15,
            'interception_force_retreat_on_dominance' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | New commander onboarding
    |--------------------------------------------------------------------------
    */
    'onboarding' => [
        'completion_reward' => [
            'electricity' => 75,
            'iron' => 30,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Daily login rewards (7-day cycle, UTC calendar days)
    | Approx. 15–40 CR per day; day 7 ~75 CR — below a full mining run total.
    |--------------------------------------------------------------------------
    */
    'daily_rewards' => [
        'cycle_length' => 7,
        'cycle' => [
            1 => ['electricity' => 25, 'iron' => 15],
            2 => ['electricity' => 30, 'iron' => 10, 'iridium' => 5],
            3 => ['electricity' => 35, 'gas' => 12],
            4 => ['electricity' => 40, 'iron' => 20, 'iridium' => 8],
            5 => ['electricity' => 45, 'iron' => 15, 'gas' => 10],
            6 => ['electricity' => 55, 'iron' => 25, 'iridium' => 12],
            7 => ['electricity' => 75, 'iron' => 30, 'iridium' => 15, 'gas' => 10],
        ],
        'streak_milestone_days' => [7, 14, 30],
    ],

    'daily_briefings' => [
        [
            'key' => 'mining',
            'title' => 'Extraction priority',
            'body' => 'Sector :sector favors :focus materials. Run a no-cost drone sweep if mining arrays are ready.',
        ],
        [
            'key' => 'missions',
            'title' => 'Contract window',
            'body' => 'One active contract at a time. Resolve debriefs promptly to keep the mission channel open.',
        ],
        [
            'key' => 'fleet',
            'title' => 'Fleet readiness',
            'body' => 'Idle hulls power missions and combat. Repair damaged ships before engaging hostiles.',
        ],
        [
            'key' => 'diplomacy',
            'title' => 'Faction channels',
            'body' => 'Standing with :faction neighbors shifts from missions in their space. Check Diplo when channels are open.',
        ],
        [
            'key' => 'sector',
            'title' => 'Lane awareness',
            'body' => 'You are anchored in :sector. Map jumps change mining bonuses — plan around jump cooldowns.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Background game tick (game:tick / scheduler)
    |--------------------------------------------------------------------------
    */
    'game_tick' => [
        'enabled' => true,
        'auto_resolve_missions' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | World events & command briefings
    |--------------------------------------------------------------------------
    */
    'world_events' => [
        'max_active_per_player' => 2,
        'min_hours_between' => 8,
        'tick_assign_chance_percent' => 4,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin bootstrap (roles seeder)
    |--------------------------------------------------------------------------
    */
    'admin' => [
        'super_admin_email' => env('GALACTIC_SUPER_ADMIN_EMAIL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Alliances (round-bound, sector = planet)
    |--------------------------------------------------------------------------
    */
    'alliances' => [
        'pre_season_weeks' => 1,
        'activation_fee_cents' => 999,
        'max_members_per_alliance' => 20,
        'max_alliances_per_sector' => 20,
        'scoring' => [
            'points_per_level' => 100,
            'credits_divisor' => 1000,
            'mission_success_points' => 10,
        ],
        'support_troops' => [
            'max_per_pledge' => 1000,
        ],
        'scoring' => [
            'points_per_level' => 100,
            'credits_divisor' => 1000,
            'mission_success_points' => 10,
        ],
    ],

];
