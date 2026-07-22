<?php

namespace App\Support;

use App\Enums\MissionRiskLevel;
use App\Enums\SectorResourceFocus;
use App\Models\Mission;

use App\Support\ResourceMap;

class GameBalance
{
    public static function experienceRequiredForLevel(int $level): int
    {
        $perLevel = (int) config('galactic.progression.experience_per_level', 100);

        return max(0, ($level - 1) * $perLevel);
    }

    public static function levelFromExperience(int $experience): int
    {
        $perLevel = (int) config('galactic.progression.experience_per_level', 100);

        return max(1, (int) floor($experience / $perLevel) + 1);
    }

    public static function experienceProgress(int $experience): array
    {
        $level = self::levelFromExperience($experience);
        $perLevel = (int) config('galactic.progression.experience_per_level', 100);
        $intoLevel = $experience - self::experienceRequiredForLevel($level);

        return [
            'level' => $level,
            'current' => $intoLevel,
            'needed' => $perLevel,
            'percent' => $perLevel > 0 ? (int) min(100, round(($intoLevel / $perLevel) * 100)) : 100,
        ];
    }

    public static function missionCreditMultiplier(int $level): float
    {
        $bonus = (int) config('galactic.progression.credit_bonus_percent_per_level', 2);

        return 1 + (($level - 1) * ($bonus / 100));
    }

    /**
     * @return array<string, int>
     */
    public static function scaledMissionRewards(Mission $mission, int $commanderLevel): array
    {
        $multiplier = self::missionCreditMultiplier($commanderLevel);

        return ResourceMap::withLegacyAliases([
            'credits' => (int) round($mission->reward_credits * $multiplier),
            'iron' => $mission->reward_iron,
            'crystal' => $mission->reward_crystal,
            'gas' => $mission->reward_gas,
        ]);
    }

    public static function riskDurationMultiplier(MissionRiskLevel $risk): float
    {
        return match ($risk) {
            MissionRiskLevel::Low => 1.0,
            MissionRiskLevel::Medium => 1.35,
            MissionRiskLevel::High => 1.75,
        };
    }

    /**
     * Reference payout for seeding — duration × base × risk.
     *
     * @return array{credits: int, iron: int, crystal: int, gas: int}
     */
    public static function suggestedMissionRewards(int $durationMinutes, MissionRiskLevel $risk): array
    {
        $scale = self::riskDurationMultiplier($risk) * ($durationMinutes / 15);

        return [
            'credits' => (int) round(90 * $scale),
            'iron' => (int) round(55 * $scale),
            'crystal' => (int) round(25 * $scale),
            'gas' => (int) round(12 * $scale),
        ];
    }

    /**
     * Multiplier for a mining reward resource based on sector resource focus.
     */
    public static function sectorMiningMultiplier(SectorResourceFocus $focus, string $miningActionKey, string $resourceKey): float
    {
        $focusedBonus = 1 + ((int) config('galactic.sectors.mining_focus_bonus_percent', 25) / 100);
        $balancedBonus = 1 + ((int) config('galactic.sectors.mining_balanced_bonus_percent', 10) / 100);

        $actionFocus = match ($miningActionKey) {
            'iron_drone' => SectorResourceFocus::Iron,
            'crystal_rig' => SectorResourceFocus::Crystal,
            'gas_scan' => SectorResourceFocus::Gas,
            default => null,
        };

        if ($focus === SectorResourceFocus::Balanced) {
            return $balancedBonus;
        }

        if ($actionFocus !== null && $focus === $actionFocus && $resourceKey !== 'credits') {
            return $focusedBonus;
        }

        if ($focus === SectorResourceFocus::Iron && $resourceKey === 'iron' && $miningActionKey === 'iron_drone') {
            return $focusedBonus;
        }

        if ($focus === SectorResourceFocus::Crystal && $resourceKey === 'crystal') {
            return $focusedBonus;
        }

        if ($focus === SectorResourceFocus::Gas && $resourceKey === 'gas') {
            return $focusedBonus;
        }

        return 1.0;
    }

    /**
     * @param  array<string, int>  $rewards
     * @return array<string, int>
     */
    public static function applySectorMiningBonuses(array $rewards, SectorResourceFocus $focus, string $miningActionKey): array
    {
        $adjusted = [];

        foreach ($rewards as $resource => $amount) {
            $multiplier = self::sectorMiningMultiplier($focus, $miningActionKey, $resource);
            $adjusted[$resource] = (int) max(0, round($amount * $multiplier));
        }

        return $adjusted;
    }
}
