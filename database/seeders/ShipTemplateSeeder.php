<?php

namespace Database\Seeders;

use App\Models\ShipTemplate;
use Illuminate\Database\Seeder;

class ShipTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            ['Scout Corvette', 'Scout Corvette', 80, 12, 8, 14, 200],
            ['Strike Fighter', 'Strike Fighter', 100, 18, 10, 12, 280],
            ['Industrial Hauler', 'Industrial Hauler', 120, 6, 14, 8, 220],
        ];

        foreach ($templates as [$name, $class, $hp, $atk, $def, $spd, $repair]) {
            ShipTemplate::query()->updateOrCreate(
                ['ship_class' => $class],
                [
                    'name' => $name,
                    'max_health' => $hp,
                    'attack' => $atk,
                    'defense' => $def,
                    'speed' => $spd,
                    'repair_cost_credits' => $repair,
                    'is_active' => true,
                ]
            );
        }
    }
}
