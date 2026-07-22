<?php

namespace App\Services\Balance;

use App\Services\Balance\CombatFormulaService;

/**
 * Compare fleet strike outcomes under current or hypothetical balance settings.
 */
final class BalanceSimulationService
{
    public function __construct(
        private CombatFormulaService $combat,
        private GameBalanceService $balance,
    ) {}

    /**
     * @param  array{
     *     attacker_power: int,
     *     defender_power: int,
     *     iterations?: int,
     *     overrides?: array<string, mixed>
     * }  $input
     * @return array{
     *     sample: array<string, mixed>,
     *     aggregate: array<string, int|float>,
     *     settings_used: array<string, mixed>
     * }
     */
    public function simulateFleetStrike(array $input): array
    {
        $attackerPower = max(1, (int) ($input['attacker_power'] ?? 1));
        $defenderPower = max(1, (int) ($input['defender_power'] ?? 1));
        $iterations = min(500, max(1, (int) ($input['iterations'] ?? 1)));
        $overrides = is_array($input['overrides'] ?? null) ? $input['overrides'] : null;

        $settingsUsed = $this->balance->combatSnapshot();

        if ($overrides !== null) {
            foreach ($overrides as $key => $value) {
                if (is_string($key)) {
                    $settingsUsed[$key] = $this->balance->normalizeValue($key, $value);
                }
            }
        }

        $wins = 0;
        $losses = 0;
        $draws = 0;
        $attackerLossTotal = 0.0;
        $defenderLossTotal = 0.0;

        for ($i = 0; $i < $iterations; $i++) {
            $result = $this->combat->resolveFleetStrike($attackerPower, $defenderPower, $settingsUsed);
            match ($result['outcome']) {
                \App\Enums\FleetStrikeCombatOutcome::Win => $wins++,
                \App\Enums\FleetStrikeCombatOutcome::Loss => $losses++,
                default => $draws++,
            };
            $attackerLossTotal += $result['attacker_loss_fraction'];
            $defenderLossTotal += $result['defender_loss_fraction'];
        }

        $sample = $this->combat->resolveFleetStrike($attackerPower, $defenderPower, $settingsUsed);
        $sample['attacker_power'] = $attackerPower;
        $sample['defender_power'] = $defenderPower;

        return [
            'sample' => $sample,
            'aggregate' => [
                'iterations' => $iterations,
                'wins' => $wins,
                'losses' => $losses,
                'draws' => $draws,
                'win_rate' => $iterations > 0 ? round($wins / $iterations, 4) : 0.0,
                'avg_attacker_loss_fraction' => $iterations > 0 ? round($attackerLossTotal / $iterations, 4) : 0.0,
                'avg_defender_loss_fraction' => $iterations > 0 ? round($defenderLossTotal / $iterations, 4) : 0.0,
            ],
            'settings_used' => $settingsUsed,
        ];
    }
}
