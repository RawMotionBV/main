<?php

namespace App\Services\AdminBalance;

/**
 * Read-only admin helpers for comparing economy data. Not used by gameplay logic.
 */
final class BalanceMetrics
{
    public static function perHour(float|int $amount, int $durationMinutes): ?float
    {
        if ($durationMinutes < 1) {
            return null;
        }

        return round(((float) $amount) / ($durationMinutes / 60), 2);
    }

    public static function durationBand(int $minutes): string
    {
        if ($minutes < 30) {
            return 'short';
        }
        if ($minutes <= 120) {
            return 'medium';
        }

        return 'long';
    }

    /**
     * Rough combined resource score for sorting (not in-game currency).
     */
    public static function resourceScore(int $iron, int $crystal, int $gas): int
    {
        return $iron + $crystal + $gas;
    }

    public static function resourceScorePerHour(int $iron, int $crystal, int $gas, int $durationMinutes): ?float
    {
        $score = self::resourceScore($iron, $crystal, $gas);

        return self::perHour($score, $durationMinutes);
    }

    /**
     * @param  array<string, int>  $rewards
     */
    public static function rewardsTotal(array $rewards): int
    {
        return (int) array_sum(array_map('intval', $rewards));
    }

    public static function mineOutputPerHour(int $productionAmount, int $cooldownMinutes): ?float
    {
        if ($cooldownMinutes < 1) {
            return null;
        }

        return self::perHour($productionAmount, $cooldownMinutes);
    }

    /**
     * @param  array<string, int>  $costs
     */
    public static function costsTotal(array $costs): int
    {
        return self::rewardsTotal($costs);
    }

    public static function roundLengthMinutes(int $weeks): int
    {
        return $weeks * 7 * 24 * 60;
    }

    /**
     * @param  list<int>  $values
     */
    public static function barChartScale(array $values): array
    {
        if ($values === []) {
            return [];
        }

        $max = max(array_map(fn ($v) => (float) $v, $values));
        if ($max < 1) {
            $max = 1.0;
        }

        return array_map(fn ($v) => round(((float) $v / $max) * 100, 1), $values);
    }
}
