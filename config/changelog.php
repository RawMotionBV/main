<?php

/**
 * Player-facing summary changelog. Add new blocks at the top when shipping updates.
 */
return [

    'entries' => [
        [
            'date' => '2026-07-20',
            'title' => 'Desktop command console',
            'items' => [
                'Wider layout from 1024px (lg): left sidebar navigation and multi-panel dashboard.',
                'Mobile unchanged: bottom nav, single column, same touch spacing.',
            ],
        ],
        [
            'date' => '2026-07-20',
            'title' => 'Galactic briefings & world events',
            'items' => [
                'Occasional intel briefings delivered via the game tick.',
                'Galactic briefings panel on Command with choices on some events.',
                'Mining and mission outcomes can shift while a briefing is active.',
                'Test helper: php artisan game:deliver-briefing',
            ],
        ],
        [
            'date' => '2026-07-20',
            'title' => 'Background game tick',
            'items' => [
                'game:tick runs every minute via the Laravel scheduler.',
                'Due missions auto-resolve when their timer ends (same rules as manual debrief).',
                'Admin overview shows last tick time and due mission count.',
            ],
        ],
        [
            'date' => '2026-07-20',
            'title' => 'Daily stipend & command briefing',
            'items' => [
                '7-day daily login reward track with streak-friendly rules (UTC days).',
                'Rotating daily command briefing text on the stipend panel.',
                'Completion bonus on finishing the training brief.',
            ],
        ],
        [
            'date' => '2026-07-20',
            'title' => 'New commander training',
            'items' => [
                'Step-by-step onboarding on first login (resources, mining, fleet, missions, log, sector).',
                'Skip anytime; Training link replays the reference guide.',
            ],
        ],
        [
            'date' => '2026-07-20',
            'title' => 'Mobile command UI polish',
            'items' => [
                'Bottom nav: Command, Map, Diplo, Combat.',
                'Unified cards, buttons, flash alerts, and empty states.',
                'Command HUD for missions, mining, and sector status.',
            ],
        ],
        [
            'date' => '2026-07-20',
            'title' => 'Core game systems (playable)',
            'items' => [
                'Resources, mining, fleet repair, missions, progression & cooldowns.',
                'Sectors & travel, factions & diplomacy, combat encounters.',
                'Event signal log, admin dev tools, auto setup on registration.',
            ],
        ],
        [
            'date' => '2026-07-20',
            'title' => 'Fixes & infrastructure',
            'items' => [
                'Route registration fix (Map / Diplo / Combat links).',
                'Database migrations for sectors, factions, combat, onboarding, daily rewards, world events.',
            ],
        ],
    ],

];
