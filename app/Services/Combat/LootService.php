<?php

namespace App\Services\Combat;

use App\Models\Battle;
use App\Models\PlayerResource;
use App\Models\User;
use App\Support\ResourceMap;
use Illuminate\Support\Facades\DB;

class LootService
{
    /**
     * @return array<string, int>
     */
    public function applyForBattle(Battle $battle, User $winner, User $loser, float $lootMultiplier): array
    {
        if ($lootMultiplier <= 0) {
            return [];
        }

        /** @var list<string> $enabledRaw */
        $enabledRaw = $battle->snapshotValue('loot.enabled_resources', ResourceMap::keys());
        $maxPercent = (float) $battle->snapshotValue('loot.max_percent_per_resource', 25);

        $enabled = [];
        foreach ($enabledRaw as $resourceKey) {
            $canonical = ResourceMap::resolveKey((string) $resourceKey);
            if ($canonical !== null) {
                $enabled[$canonical] = true;
            }
        }
        $enabled = array_keys($enabled);

        return DB::transaction(function () use ($winner, $loser, $lootMultiplier, $enabled, $maxPercent): array {
            /** @var PlayerResource $loserResources */
            $loserResources = PlayerResource::query()
                ->where('user_id', $loser->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var PlayerResource $winnerResources */
            $winnerResources = PlayerResource::query()
                ->where('user_id', $winner->id)
                ->lockForUpdate()
                ->firstOrFail();

            $transferred = [];

            foreach ($enabled as $resourceKey) {
                if (! in_array($resourceKey, ResourceMap::keys(), true)) {
                    continue;
                }

                $held = (int) $loserResources->{$resourceKey};
                $cap = (int) floor($held * ($maxPercent / 100));
                $amount = (int) floor($cap * $lootMultiplier);

                if ($amount <= 0) {
                    continue;
                }

                $loserResources->{$resourceKey} = max(0, $held - $amount);
                $winnerResources->{$resourceKey} = (int) $winnerResources->{$resourceKey} + $amount;
                $transferred[$resourceKey] = $amount;
            }

            $loserResources->save();
            $winnerResources->save();

            return $transferred;
        });
    }
}
