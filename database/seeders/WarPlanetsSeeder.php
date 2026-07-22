<?php

namespace Database\Seeders;

use App\Models\Planet;
use Illuminate\Database\Seeder;

class WarPlanetsSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Kepler-7b', 'Vanguard Prime', 'Helios Reach', 'Cinder IV', 'Aurora Belt',
        ];

        foreach ($names as $i => $name) {
            Planet::query()->updateOrCreate(
                ['slug' => str($name)->slug()->toString()],
                [
                    'name' => $name,
                    'max_players' => 20,
                    'sort_order' => $i,
                    'is_active' => true,
                ],
            );
        }
    }
}
