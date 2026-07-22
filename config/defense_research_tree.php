<?php

/**
 * Data-driven defense research tree. Add nodes, branches, prerequisites, and unlocks here;
 * DefenseResearchTreeSeeder syncs this into research_definitions + research_prerequisites.
 *
 * Node fields:
 * - key, branch, tier (basic|advanced|elite|capstone), sort_order
 * - title, description, cost_json, build_seconds
 * - prerequisite_keys: list of research definition keys
 * - effect: research effect_json (type unlock_buildings + building_keys, branch/tier echoed for UI)
 */
return [

    'category' => [
        'key' => 'defense',
        'name' => 'Defense',
        'description' => 'Shield emitters, laser batteries, and integrated planetary fortification.',
        'sort_order' => 35,
    ],

    'branches' => [
        'shields' => [
            'name' => 'Shield technology',
            'description' => 'Planetary shields, emitters, and capital-grade barrier arrays.',
            'sort_order' => 10,
        ],
        'lasers' => [
            'name' => 'Laser defense systems',
            'description' => 'Point-defense turrets and heavy laser grids for strike interception.',
            'sort_order' => 20,
        ],
        'integrated' => [
            'name' => 'Integrated defense',
            'description' => 'Cross-branch fortifications requiring shield and laser mastery.',
            'sort_order' => 30,
        ],
        // Future branches (add nodes with branch key only): missiles, anti_air, orbital, jammers
    ],

    'tier_labels' => [
        'basic' => 'Tier I — Basic',
        'advanced' => 'Tier II — Advanced',
        'elite' => 'Tier III — Elite',
        'capstone' => 'Capstone',
    ],

    'nodes' => [
        [
            'key' => 'defense_shields_basic',
            'branch' => 'shields',
            'tier' => 'basic',
            'sort_order' => 10,
            'title' => 'Basic planetary shields',
            'description' => 'Unlocks planetary shield grid construction — absorbs incoming strike damage.',
            'cost_json' => ['iron' => 90, 'electricity' => 120, 'iridium' => 40],
            'build_seconds' => 120,
            'prerequisite_keys' => [],
            'effect' => [
                'type' => 'unlock_buildings',
                'branch' => 'shields',
                'tier' => 'basic',
                'building_keys' => ['planetary_shield'],
                'message' => 'Shield grid schematics archived. Planetary shield pads are now available in the buildings module.',
            ],
        ],
        [
            'key' => 'defense_shields_advanced',
            'branch' => 'shields',
            'tier' => 'advanced',
            'sort_order' => 20,
            'title' => 'Advanced shield matrix',
            'description' => 'Unlocks rechargeable shield generators with faster recovery after battles.',
            'cost_json' => ['iron' => 140, 'electricity' => 180, 'iridium' => 90],
            'build_seconds' => 180,
            'prerequisite_keys' => ['defense_shields_basic'],
            'effect' => [
                'type' => 'unlock_buildings',
                'branch' => 'shields',
                'tier' => 'advanced',
                'building_keys' => ['shield_generator'],
                'message' => 'Advanced shield matrix online. Shield generators can be built on assigned worlds.',
            ],
        ],
        [
            'key' => 'defense_shields_elite',
            'branch' => 'shields',
            'tier' => 'elite',
            'sort_order' => 30,
            'title' => 'Capital shield lattice',
            'description' => 'Unlocks capital-grade shield arrays and higher-tier upgrades for existing shield grids.',
            'cost_json' => ['iron' => 200, 'electricity' => 260, 'iridium' => 160, 'gas' => 50],
            'build_seconds' => 360,
            'prerequisite_keys' => ['defense_shields_advanced'],
            'effect' => [
                'type' => 'unlock_buildings',
                'branch' => 'shields',
                'tier' => 'elite',
                'building_keys' => ['capital_shield_array'],
                'message' => 'Capital shield lattice calibrated. Array platforms and elite shield upgrades are authorized.',
            ],
        ],
        [
            'key' => 'defense_lasers_basic',
            'branch' => 'lasers',
            'tier' => 'basic',
            'sort_order' => 40,
            'title' => 'Laser point defense',
            'description' => 'Unlocks laser turret batteries that add planetary defense power during fleet strikes.',
            'cost_json' => ['iron' => 100, 'electricity' => 110, 'gas' => 40],
            'build_seconds' => 130,
            'prerequisite_keys' => [],
            'effect' => [
                'type' => 'unlock_buildings',
                'branch' => 'lasers',
                'tier' => 'basic',
                'building_keys' => ['laser_turret'],
                'message' => 'Laser targeting algorithms integrated. Turret batteries available for construction.',
            ],
        ],
        [
            'key' => 'defense_lasers_advanced',
            'branch' => 'lasers',
            'tier' => 'advanced',
            'sort_order' => 50,
            'title' => 'Heavy laser grid',
            'description' => 'Unlocks heavy laser grids with stronger defensive firepower.',
            'cost_json' => ['iron' => 160, 'iridium' => 100, 'electricity' => 200, 'gas' => 60],
            'build_seconds' => 210,
            'prerequisite_keys' => ['defense_lasers_basic'],
            'effect' => [
                'type' => 'unlock_buildings',
                'branch' => 'lasers',
                'tier' => 'advanced',
                'building_keys' => ['advanced_laser_battery'],
                'message' => 'Heavy laser grid plans unlocked for planetary construction queues.',
            ],
        ],
        [
            'key' => 'defense_lasers_elite',
            'branch' => 'lasers',
            'tier' => 'elite',
            'sort_order' => 60,
            'title' => 'Siege laser platform',
            'description' => 'Unlocks siege-class laser platforms with elite defensive output.',
            'cost_json' => ['iron' => 210, 'iridium' => 140, 'electricity' => 280, 'gas' => 90],
            'build_seconds' => 390,
            'prerequisite_keys' => ['defense_lasers_advanced'],
            'effect' => [
                'type' => 'unlock_buildings',
                'branch' => 'lasers',
                'tier' => 'elite',
                'building_keys' => ['siege_laser_platform'],
                'message' => 'Siege laser platforms cleared for deployment on fortified worlds.',
            ],
        ],
        [
            'key' => 'defense_fortification',
            'branch' => 'integrated',
            'tier' => 'capstone',
            'sort_order' => 70,
            'title' => 'Orbital fortification',
            'description' => 'Unlocks orbital fortresses — requires elite shield and laser mastery on both branches.',
            'cost_json' => ['iron' => 220, 'iridium' => 150, 'electricity' => 260, 'gas' => 80],
            'build_seconds' => 300,
            'prerequisite_keys' => ['defense_shields_elite', 'defense_lasers_elite'],
            'effect' => [
                'type' => 'unlock_buildings',
                'branch' => 'integrated',
                'tier' => 'capstone',
                'building_keys' => ['orbital_fortress'],
                'message' => 'Fortress construction enabled. Coordinate with allies for interception coverage.',
            ],
        ],
    ],
];
