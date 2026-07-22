<?php

namespace App\Services\Combat;

use App\Enums\FleetStrikeCombatOutcome;
use App\Models\Ship;
use App\Models\User;
use App\Services\War\BattlePowerCalculator;
use App\Services\War\ResearchService;
use App\Support\CombatPower;
use App\Support\GalacticSettings;
use Illuminate\Support\Collection;

final class FleetStrikeCombatCalculator
{
    public function __construct(
        private BattlePowerCalculator $powerCalculator,
        private ResearchService $researchService,
    ) {}

    /**
     * @param  Collection<int, Ship>  $attackerShips
     * @param  Collection<int, Ship>  $defenderShips
     * @return array{
     *     outcome: FleetStrikeCombatOutcome,
     *     attacker_power: int,
     *     defender_power: int,
     *     attacker_roll: int,
     *     defender_roll: int,
     *     attacker_loss_fraction: float,
     *     defender_loss_fraction: float,
     *     planet_damage: int,
     *     loot_allowed: bool
     * }
     */
    public function compute(
        User $attacker,
        User $defender,
        Collection $attackerShips,
        Collection $defenderShips,
    ): array {
        $attackerPower = (int) $attackerShips->sum(fn (Ship $s) => CombatPower::shipContribution($s));
        $attackerPower = (int) round(max(1, $attackerPower) * (1 + $this->researchService->attackBonusFraction($attacker)));

        $defenderPower = max(1, $this->powerCalculator->defensePower($defender));
        if ($defenderShips->isNotEmpty()) {
            $defenderPower = (int) round(max(1, $defenderShips->sum(fn (Ship $s) => (int) $s->attack + (int) $s->defense))
                * (1 + $this->researchService->defenseBonusFraction($defender)));
        }

        $attackerRoll = $this->roll($attackerPower);
        $defenderRoll = $this->roll($defenderPower);

        $ratio = (float) GalacticSettings::get('fleet_strike.victory_ratio', config('galactic.war.fleet_strike.victory_ratio', 1.02));
        $drawBand = (float) GalacticSettings::get('fleet_strike.draw_band', config('galactic.war.fleet_strike.draw_band', 0.03));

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

        $lossProfile = $this->lossFractions($outcome);
        $planetDamage = $outcome === FleetStrikeCombatOutcome::Win
            ? (int) GalacticSettings::get('fleet_strike.planet_damage_on_win', config('galactic.war.fleet_strike.planet_damage_on_win', 8))
            : ($outcome === FleetStrikeCombatOutcome::Draw
                ? (int) GalacticSettings::get('fleet_strike.planet_damage_on_draw', config('galactic.war.fleet_strike.planet_damage_on_draw', 3))
                : 0);

        $lootAllowed = $outcome === FleetStrikeCombatOutcome::Win
            && (bool) GalacticSettings::get('fleet_strike.loot_enabled', config('galactic.war.fleet_strike.loot_enabled', true));

        return [
            'outcome' => $outcome,
            'attacker_power' => $attackerPower,
            'defender_power' => $defenderPower,
            'attacker_roll' => $attackerRoll,
            'defender_roll' => $defenderRoll,
            'attacker_loss_fraction' => $lossProfile['attacker'],
            'defender_loss_fraction' => $lossProfile['defender'],
            'planet_damage' => $planetDamage,
            'loot_allowed' => $lootAllowed,
        ];
    }

    /**
     * @return array{attacker: float, defender: float}
     */
    private function lossFractions(FleetStrikeCombatOutcome $outcome): array
    {
        $cfg = config('galactic.war.fleet_strike.loss_fractions', []);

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

    private function roll(int $basePower): int
    {
        if ((bool) config('galactic.war.battle.deterministic', false)) {
            return $basePower;
        }

        $min = (float) config('galactic.war.battle.variance_min', 0.95);
        $max = (float) config('galactic.war.battle.variance_max', 1.05);
        $factor = random_int((int) ($min * 100), (int) ($max * 100)) / 100;

        return (int) round($basePower * $factor);
    }
}
