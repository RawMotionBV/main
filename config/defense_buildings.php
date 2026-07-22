<?php

/**
 * Central data-driven defense building dataset.
 *
 * Synced to building_definitions by DefenseBuildingDefinitionsSeeder.
 * Read at runtime by DefenseBuildingCatalog (UI + combat).
 *
 * Add new types under `types`, new tiers under `tiers`, new rows under `buildings`.
 */
return [

    'defaults' => [
        'max_level' => 5,
        'cost' => [
            'base' => ['iron' => 120, 'electricity' => 80, 'iridium' => 40],
            'level_multiplier' => 1.55,
        ],
        'build_seconds' => [
            'base' => 900,
            'level_multiplier' => 1.2,
        ],
        'level_scaling' => [
            'hp_per_level_linear' => true,
            'defense_power_per_level_linear' => true,
        ],
    ],

    'types' => [
        'shield' => [
            'label' => 'Shield installation',
            'description' => 'Absorbs strike damage and protects planetary loot.',
        ],
        'laser' => [
            'label' => 'Laser defense',
            'description' => 'Adds defense power and retaliation during fleet strikes.',
        ],
        'integrated' => [
            'label' => 'Integrated fortification',
            'description' => 'Cross-branch stations combining multiple defense roles.',
        ],
        // Future: missile, anti_air, orbital, jammer, amplifier
    ],

    'tiers' => [
        'basic' => 'Tier I — Basic',
        'advanced' => 'Tier II — Advanced',
        'elite' => 'Tier III — Elite',
        'capstone' => 'Capstone',
    ],

    'buildings' => [
        [
            'key' => 'planetary_shield',
            'name' => 'Planetary shield grid',
            'description' => 'Absorbs incoming strike damage before it reaches surface installations.',
            'type' => 'shield',
            'tier' => 'basic',
            'sort_order' => 40,
            'research' => [
                'construct' => ['defense_shields_basic'],
                'by_level' => [
                    4 => ['defense_shields_elite'],
                ],
            ],
            'upgrade_path' => [
                'previous' => null,
                'next' => 'shield_generator',
            ],
            'combat' => [
                'layer_type' => 'shield',
                'base_hp_per_level' => 450,
                'shield_absorb_percent' => 0.35,
                'loot_block_percent' => 0.15,
                'defense_power_per_level' => 0,
                'recharge_seconds' => null,
            ],
        ],
        [
            'key' => 'shield_generator',
            'name' => 'Shield generator',
            'description' => 'Rechargeable emitter that reinforces the planetary shield network.',
            'type' => 'shield',
            'tier' => 'advanced',
            'sort_order' => 41,
            'research' => [
                'construct' => ['defense_shields_advanced'],
            ],
            'upgrade_path' => [
                'previous' => 'planetary_shield',
                'next' => 'capital_shield_array',
            ],
            'combat' => [
                'layer_type' => 'generator',
                'base_hp_per_level' => 320,
                'shield_absorb_percent' => 0.22,
                'loot_block_percent' => 0.0,
                'defense_power_per_level' => 0,
                'recharge_seconds' => 5400,
            ],
        ],
        [
            'key' => 'capital_shield_array',
            'name' => 'Capital shield array',
            'description' => 'Elite barrier ring with high absorb capacity and loot protection.',
            'type' => 'shield',
            'tier' => 'elite',
            'sort_order' => 42,
            'research' => [
                'construct' => ['defense_shields_elite'],
            ],
            'upgrade_path' => [
                'previous' => 'shield_generator',
                'next' => null,
            ],
            'combat' => [
                'layer_type' => 'shield',
                'base_hp_per_level' => 620,
                'shield_absorb_percent' => 0.48,
                'loot_block_percent' => 0.22,
                'defense_power_per_level' => 0,
                'recharge_seconds' => null,
            ],
        ],
        [
            'key' => 'laser_turret',
            'name' => 'Laser turret battery',
            'description' => 'Point-defense turrets that add direct defensive firepower during fleet strikes.',
            'type' => 'laser',
            'tier' => 'basic',
            'sort_order' => 43,
            'research' => [
                'construct' => ['defense_lasers_basic'],
            ],
            'upgrade_path' => [
                'previous' => null,
                'next' => 'advanced_laser_battery',
            ],
            'combat' => [
                'layer_type' => 'turret',
                'base_hp_per_level' => 280,
                'shield_absorb_percent' => 0.0,
                'loot_block_percent' => 0.0,
                'defense_power_per_level' => 24,
                'laser_retaliation_weight' => 1.0,
            ],
        ],
        [
            'key' => 'advanced_laser_battery',
            'name' => 'Heavy laser grid',
            'description' => 'Advanced laser grid with high defensive output against strike fleets.',
            'type' => 'laser',
            'tier' => 'advanced',
            'sort_order' => 44,
            'research' => [
                'construct' => ['defense_lasers_advanced'],
            ],
            'upgrade_path' => [
                'previous' => 'laser_turret',
                'next' => 'siege_laser_platform',
            ],
            'combat' => [
                'layer_type' => 'turret',
                'base_hp_per_level' => 360,
                'shield_absorb_percent' => 0.0,
                'loot_block_percent' => 0.0,
                'defense_power_per_level' => 38,
                'laser_retaliation_weight' => 1.0,
            ],
        ],
        [
            'key' => 'siege_laser_platform',
            'name' => 'Siege laser platform',
            'description' => 'Elite laser platform with maximum planetary defense contribution.',
            'type' => 'laser',
            'tier' => 'elite',
            'sort_order' => 45,
            'research' => [
                'construct' => ['defense_lasers_elite'],
            ],
            'upgrade_path' => [
                'previous' => 'advanced_laser_battery',
                'next' => null,
            ],
            'combat' => [
                'layer_type' => 'turret',
                'base_hp_per_level' => 480,
                'shield_absorb_percent' => 0.0,
                'loot_block_percent' => 0.0,
                'defense_power_per_level' => 52,
                'laser_retaliation_weight' => 1.15,
            ],
        ],
        [
            'key' => 'orbital_fortress',
            'name' => 'Orbital fortress',
            'description' => 'Heavy station that boosts defense power and allied interception resistance.',
            'type' => 'integrated',
            'tier' => 'capstone',
            'sort_order' => 46,
            'research' => [
                'construct' => ['defense_fortification'],
            ],
            'upgrade_path' => [
                'previous' => null,
                'next' => null,
            ],
            'combat' => [
                'layer_type' => 'station',
                'base_hp_per_level' => 650,
                'shield_absorb_percent' => 0.0,
                'loot_block_percent' => 0.0,
                'defense_power_per_level' => 38,
                'defender_loss_reduction' => 0.1,
                'interception_resistance' => 0.15,
                'laser_retaliation_weight' => 0.85,
            ],
        ],
    ],
];
