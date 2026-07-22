<?php

namespace Database\Seeders;

use App\Models\Faction;
use App\Models\Sector;
use Illuminate\Database\Seeder;

class FactionSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            [
                'name' => 'Terran Vanguard',
                'slug' => 'terran-vanguard',
                'description' => 'Core-world fleets, disciplined logistics, and a mandate to keep human space unified under stable law.',
                'doctrine' => 'Order through strength and shared infrastructure.',
                'home_sector_slug' => 'sol-prime',
                'is_playable' => true,
            ],
            [
                'name' => 'Helios Trade Union',
                'slug' => 'helios-trade-union',
                'description' => 'Merchant flotillas and fuel brokers who treat diplomacy as another tradable commodity.',
                'doctrine' => 'Prosperity flows where contracts are honored.',
                'home_sector_slug' => 'outer-rift',
                'is_playable' => false,
            ],
            [
                'name' => 'Crimson Dominion',
                'slug' => 'crimson-dominion',
                'description' => 'Expansive warlords who prize iron, fear, and decisive shows of force along contested belts.',
                'doctrine' => 'Take ground, hold ground, tax ground.',
                'home_sector_slug' => 'red-nebula',
                'is_playable' => false,
            ],
            [
                'name' => 'Free Miners Collective',
                'slug' => 'free-miners-collective',
                'description' => 'Independent claim jumpers and crystal crews who resist corporate charter law.',
                'doctrine' => 'The void belongs to those who work it.',
                'home_sector_slug' => 'crystal-expanse',
                'is_playable' => false,
            ],
            [
                'name' => 'Silent Orbit Syndicate',
                'slug' => 'silent-orbit-syndicate',
                'description' => 'Smugglers and salvage barons operating from wreck-strewn lanes with plausible deniability.',
                'doctrine' => 'Visibility is a liability; profit is not.',
                'home_sector_slug' => 'graveyard-belt',
                'is_playable' => false,
            ],
        ];

        foreach ($catalog as $entry) {
            $sector = Sector::query()->where('slug', $entry['home_sector_slug'])->first();

            Faction::query()->updateOrCreate(
                ['slug' => $entry['slug']],
                [
                    'name' => $entry['name'],
                    'description' => $entry['description'],
                    'doctrine' => $entry['doctrine'],
                    'home_sector_id' => $sector?->id,
                    'is_playable' => $entry['is_playable'],
                    'is_active' => true,
                ],
            );
        }

        $controls = [
            'sol-prime' => 'terran-vanguard',
            'outer-rift' => 'helios-trade-union',
            'crystal-expanse' => 'free-miners-collective',
            'red-nebula' => 'crimson-dominion',
            'graveyard-belt' => 'silent-orbit-syndicate',
        ];

        foreach ($controls as $sectorSlug => $factionSlug) {
            $sector = Sector::query()->where('slug', $sectorSlug)->first();
            $faction = Faction::query()->where('slug', $factionSlug)->first();

            if ($sector !== null && $faction !== null) {
                $sector->update(['controlling_faction_id' => $faction->id]);
            }
        }
    }
}
