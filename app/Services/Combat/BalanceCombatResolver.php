<?php

namespace App\Services\Combat;

use App\Models\Battle;

class BalanceCombatResolver
{
    /**
     * @return array{
     *     attack_power: int,
     *     defense_power: int,
     *     loot_multiplier: float,
     *     defense_stopped: bool,
     *     winner_user_id: int|null,
     *     summary: string
     * }
     */
    public function resolve(Battle $battle, int $attackPower, int $defensePower): array
    {
        $thresholdRatio = (float) $battle->snapshotValue('combat.defense_stop_threshold_ratio', 1.0);
        $denominator = (float) $battle->snapshotValue('combat.loot_power_ratio_denominator', 1.25);
        $minMargin = (float) $battle->snapshotValue('loot.min_winner_margin', 0.08);

        $defenseStopped = $defensePower >= (int) round($attackPower * $thresholdRatio);

        if ($defenseStopped) {
            return [
                'attack_power' => $attackPower,
                'defense_power' => $defensePower,
                'loot_multiplier' => 0.0,
                'defense_stopped' => true,
                'winner_user_id' => $battle->defender_user_id,
                'summary' => __('Defense held — assault halted with no loot.'),
            ];
        }

        $margin = $attackPower > 0
            ? ($attackPower - $defensePower) / max(1, $attackPower)
            : 0.0;

        if ($margin < $minMargin) {
            return [
                'attack_power' => $attackPower,
                'defense_power' => $defensePower,
                'loot_multiplier' => 0.0,
                'defense_stopped' => false,
                'winner_user_id' => $battle->defender_user_id,
                'summary' => __('Attack failed to achieve minimum margin — no loot transferred.'),
            ];
        }

        $rawMultiplier = min(1.0, max(0.0, ($attackPower - $defensePower) / max(1.0, $attackPower * $denominator)));

        return [
            'attack_power' => $attackPower,
            'defense_power' => $defensePower,
            'loot_multiplier' => $rawMultiplier,
            'defense_stopped' => false,
            'winner_user_id' => $battle->attacker_user_id,
            'summary' => __('Assault succeeded with partial loot multiplier :pct%.', [
                'pct' => (int) round($rawMultiplier * 100),
            ]),
        ];
    }
}
