<?php

namespace Database\Seeders;

use App\Models\MiningAction;
use Illuminate\Database\Seeder;

class MiningActionSeeder extends Seeder
{
    public function run(): void
    {
        $order = 0;
        foreach (config('galactic.mining.actions', []) as $key => $definition) {
            $rewards = $definition['rewards'] ?? [];
            $primaryResource = array_key_first($rewards) ?: null;
            $production = $primaryResource ? (int) ($rewards[$primaryResource] ?? 0) : 0;

            MiningAction::query()->updateOrCreate(
                ['key' => $key],
                [
                    'title' => $definition['title'],
                    'detail' => $definition['detail'],
                    'cooldown_minutes' => (int) ($definition['cooldown_minutes'] ?? 5),
                    'rewards' => $rewards,
                    'costs' => $definition['costs'] ?? [],
                    'resource_output_type' => $primaryResource,
                    'production_amount' => $production,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]
            );
        }
    }
}
