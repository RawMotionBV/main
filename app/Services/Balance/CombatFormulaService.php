<?php

namespace App\Services\Balance;

use App\Enums\FleetStrikeCombatOutcome;
use App\Support\GalacticSettings;

/**
 * Server-side combat math driven by balance settings (live or snapshot overrides).
 */
final class CombatFormulaService
{
    public function __construct(
        private GameBalanceService $balance,
    ) {}

    /**
     * @param  array<string, mixed>|null  $settings
     */
    public function powerRoll(int $basePower, ?array $settings = null): int
    {
        if ($this->boolSetting('war.battle.deterministic', $settings, false)) {
            return $basePower;
        }

        $min = (float) $this->setting('war.battle.variance_min', $settings, 0.95);
        $max = (float) $this->setting('war.battle.variance_max', $settings, 1.05);
        $factor = random_int((int) round($min * 100), (int) round($max * 100)) / 100;

        return (int) round(max(1, $basePower) * $factor);
    }

    /**
     * @param  array<string, mixed>|null  $settings
     * @return array{
     *     outcome: FleetStrikeCombatOutcome,
     *     attacker_roll: int,
     *     defender_roll: int,
     *     attacker_loss_fraction: float,
     *     defender_loss_fraction: float,
     *     planet_damage: int,
     *     loot_allowed: bool
     * }
     */
    public function resolveFleetStrike(
        int $attackerPower,
        int $defenderPower,
        ?array $settings = null,
    ): array {
        $attackerRoll = $this->powerRoll($attackerPower, $settings);
        $defenderRoll = $this->powerRoll($defenderPower, $settings);

        $ratio = (float) $this->setting('war.fleet_strike.victory_ratio', $settings, 1.02);
        $drawBand = (float) $this->setting('war.fleet_strike.draw_band', $settings, 0.03);

        $relative = $attackerRoll / max(1, $defenderRoll);
        $outcome = FleetStrikeCombatOutcome::Draw;
        if ($relative >= $ratio) {
            $outcome = FleetStrikeCombatOutcome::Win;
        } elseif ($relative <= (1 / $ratio)) {
            $outcome = FleetStrikeCombatOutcome::Loss;
        } elseif (abs($relative - 1.0) <= $drawBand) {
            $outcome = FleetStrikeCombatOutcome::Draw;
        } else {
            $outcome = $attackerRoll >= $defenderRoll
                ? FleetStrikeCombatOutcome::Win
                : FleetStrikeCombatOutcome::Loss;
        }

        $lossProfile = $this->lossFractions($outcome, $settings);
        $planetDamage = $outcome === FleetStrikeCombatOutcome::Win
            ? (int) $this->setting('war.fleet_strike.planet_damage_on_win', $settings, 8)
            : ($outcome === FleetStrikeCombatOutcome::Draw
                ? (int) $this->setting('war.fleet_strike.planet_damage_on_draw', $settings, 3)
                : 0);

        $lootAllowed = $outcome === FleetStrikeCombatOutcome::Win
            && (bool) $this->setting('war.fleet_strike.loot_enabled', $settings, true);

        return [
            'outcome' => $outcome,
            'attacker_roll' => $attackerRoll,
            'defender_roll' => $defenderRoll,
            'attacker_loss_fraction' => $lossProfile['attacker'],
            'defender_loss_fraction' => $lossProfile['defender'],
            'planet_damage' => $planetDamage,
            'loot_allowed' => $lootAllowed,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $settings
     * @return array{attacker: float, defender: float}
     */
    public function lossFractions(FleetStrikeCombatOutcome $outcome, ?array $settings = null): array
    {
        /** @var array<string, float> $cfg */
        $cfg = $this->setting('war.fleet_strike.loss_fractions', $settings, []);

        return match ($outcome) {
            FleetStrikeCombatOutcome::Win => [
                'attacker' => (float) ($cfg['attacker_on_win'] ?? 0.12),
                'defender' => (float) ($cfg['defender_on_loss'] ?? 0.35),
            ],
            FleetStrikeCombatOutcome::Loss => [
                'attacker' => (float) ($cfg['attacker_on_loss'] ?? 0.55),
                'defender' => (float) ($cfg['defender_on_win'] ?? 0.15),
            ],
            FleetStrikeCombatOutcome::Draw => [
                'attacker' => (float) ($cfg['attacker_on_draw'] ?? 0.25),
                'defender' => (float) ($cfg['defender_on_draw'] ?? 0.25),
            ],
            FleetStrikeCombatOutcome::Retreat => [
                'attacker' => (float) ($cfg['attacker_on_retreat'] ?? 0.08),
                'defender' => (float) ($cfg['defender_on_retreat'] ?? 0.05),
            ],
        };
    }

    /**
     * @param  array<string, mixed>|null  $settings
     */
    private function setting(string $key, ?array $settings, mixed $default): mixed
    {
        if (is_array($settings) && array_key_exists($key, $settings)) {
            return $settings[$key];
        }

        return GalacticSettings::get($key, $default);
    }

    /**
     * @param  array<string, mixed>|null  $settings
     */
    private function boolSetting(string $key, ?array $settings, bool $default): bool
    {
        $value = $this->setting($key, $settings, $default);

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
