<?php

namespace App\Support;

use App\Enums\FactionStance;

class FactionReputation
{
    public static function min(): int
    {
        return (int) config('galactic.diplomacy.reputation_min', -100);
    }

    public static function max(): int
    {
        return (int) config('galactic.diplomacy.reputation_max', 100);
    }

    public static function clamp(int $value): int
    {
        return max(self::min(), min(self::max(), $value));
    }

    public static function stance(int $reputationValue): FactionStance
    {
        $thresholds = config('galactic.diplomacy.stance_thresholds', []);

        if ($reputationValue <= (int) ($thresholds['hostile_max'] ?? -50)) {
            return FactionStance::Hostile;
        }

        if ($reputationValue <= (int) ($thresholds['unfriendly_max'] ?? -10)) {
            return FactionStance::Unfriendly;
        }

        if ($reputationValue >= (int) ($thresholds['allied_min'] ?? 60)) {
            return FactionStance::Allied;
        }

        if ($reputationValue >= (int) ($thresholds['friendly_min'] ?? 25)) {
            return FactionStance::Friendly;
        }

        return FactionStance::Neutral;
    }
}
