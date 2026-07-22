<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default combat damage applied to defense layers by fleet strike outcome
    |--------------------------------------------------------------------------
    */
    'layer_damage_fraction' => [
        'attacker_win' => 0.45,
        'attacker_loss' => 0.15,
        'draw' => 0.25,
    ],

    'combat' => [
        'shield_absorb_multiplier' => 1.0,
        'laser_retaliation_per_100_power' => 0.015,
        'laser_retaliation_cap_fraction' => 0.35,
        'laser_retaliation_on_attacker_win' => 0.04,
        'laser_retaliation_on_draw' => 0.08,
        'laser_retaliation_on_defender_win' => 0.12,
    ],

    'default_recharge_seconds' => 7200,

    'fallback_layers' => [
        'planetary_shield' => [
            'type' => 'shield',
            'label' => 'Planetary shield grid',
            'base_hp_per_level' => 400,
            'shield_absorb_percent' => 0.4,
            'loot_block_percent' => 0.2,
        ],
        'orbital_fortress' => [
            'type' => 'station',
            'label' => 'Orbital fortress',
            'base_hp_per_level' => 600,
            'defense_power_per_level' => 35,
            'defender_loss_reduction' => 0.08,
            'interception_resistance' => 0.12,
        ],
        'laser_turret' => [
            'type' => 'turret',
            'label' => 'Laser turret battery',
            'base_hp_per_level' => 250,
            'defense_power_per_level' => 22,
        ],
        'advanced_laser_battery' => [
            'type' => 'turret',
            'label' => 'Heavy laser grid',
            'base_hp_per_level' => 360,
            'defense_power_per_level' => 38,
        ],
        'shield_generator' => [
            'type' => 'generator',
            'label' => 'Shield generator',
            'base_hp_per_level' => 300,
            'shield_absorb_percent' => 0.25,
            'recharge_seconds' => 5400,
        ],
        'capital_shield_array' => [
            'type' => 'shield',
            'label' => 'Capital shield array',
            'base_hp_per_level' => 620,
            'shield_absorb_percent' => 0.48,
            'loot_block_percent' => 0.22,
        ],
        'siege_laser_platform' => [
            'type' => 'turret',
            'label' => 'Siege laser platform',
            'base_hp_per_level' => 480,
            'defense_power_per_level' => 52,
        ],
    ],

];
