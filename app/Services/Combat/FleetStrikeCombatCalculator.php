<?php

namespace App\Services\Combat;

use App\Models\Ship;
use App\Models\User;
use App\Services\Balance\CombatFormulaService;
use App\Services\War\BattlePowerCalculator;
use App\Services\War\ResearchService;
use App\Support\CombatPower;
use Illuminate\Support\Collection;

final class FleetStrikeCombatCalculator
{
    public function __construct(
        private BattlePowerCalculator $powerCalculator,
        private ResearchService $researchService,
        private CombatFormulaService $formulas,
    ) {}

    /**
     * @param  Collection<int, Ship>  $attackerShips
     * @param  Collection<int, Ship>  $defenderShips
     * @param  array<string, mixed>|null  $balanceSettings
     * @return array{
     *     outcome: \App\Enums\FleetStrikeCombatOutcome,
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
        ?array $balanceSettings = null,
        int $extraDefenderPower = 0,
    ): array {
        $attackerPower = (int) $attackerShips->sum(fn (Ship $s) => CombatPower::shipContribution($s));
        $attackerPower = (int) round(max(1, $attackerPower) * (1 + $this->researchService->attackBonusFraction($attacker)));

        $defenderPower = max(1, $this->powerCalculator->defensePower($defender));
        if ($defenderShips->isNotEmpty()) {
            $defenderPower = (int) round(max(1, $defenderShips->sum(fn (Ship $s) => (int) $s->attack + (int) $s->defense))
                * (1 + $this->researchService->defenseBonusFraction($defender)));
        }

        $defenderPower += max(0, $extraDefenderPower);

        $resolved = $this->formulas->resolveFleetStrike($attackerPower, $defenderPower, $balanceSettings);

        return [
            'outcome' => $resolved['outcome'],
            'attacker_power' => $attackerPower,
            'defender_power' => $defenderPower,
            'attacker_roll' => $resolved['attacker_roll'],
            'defender_roll' => $resolved['defender_roll'],
            'attacker_loss_fraction' => $resolved['attacker_loss_fraction'],
            'defender_loss_fraction' => $resolved['defender_loss_fraction'],
            'planet_damage' => $resolved['planet_damage'],
            'loot_allowed' => $resolved['loot_allowed'],
        ];
    }
}
