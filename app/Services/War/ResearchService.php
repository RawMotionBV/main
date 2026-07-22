<?php

namespace App\Services\War;

use App\Models\PlayerResearch;
use App\Models\User;

final class ResearchService
{
    /**
     * Additive attack bonus fraction (e.g. 0.08 = +8%).
     */
    public function attackBonusFraction(User $user): float
    {
        $keys = config('galactic.war.attack_research_keys', ['ground_rockets', 'ground_lasers']);
        $definitions = config('galactic.war.research', []);

        $percent = 0.0;
        foreach ($keys as $key) {
            $level = $this->levelFor($user, $key);
            $perLevel = (float) ($definitions[$key]['attack_percent_per_level'] ?? 0);
            $percent += $level * $perLevel;
        }

        return $percent / 100;
    }

    /**
     * Additive defense bonus fraction.
     */
    public function defenseBonusFraction(User $user): float
    {
        $keys = config('galactic.war.defense_research_keys', ['ground_shields']);
        $definitions = config('galactic.war.research', []);

        $percent = 0.0;
        foreach ($keys as $key) {
            $level = $this->levelFor($user, $key);
            $perLevel = (float) ($definitions[$key]['defense_percent_per_level'] ?? 0);
            $percent += $level * $perLevel;
        }

        return $percent / 100;
    }

    public function levelFor(User $user, string $researchKey): int
    {
        return (int) PlayerResearch::query()
            ->where('user_id', $user->id)
            ->where('research_key', $researchKey)
            ->value('level');
    }
}
