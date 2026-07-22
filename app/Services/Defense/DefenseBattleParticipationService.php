<?php

namespace App\Services\Defense;

use App\Enums\DefenseLayerType;
use App\Enums\FleetStrikeCombatOutcome;
use App\Models\RoundPlanetAssignment;
use Illuminate\Support\Collection;

/**
 * Orchestrates planetary defense buildings inside fleet strike combat resolution.
 */
final class DefenseBattleParticipationService
{
    public function __construct(
        private DefenseCombatIntegrationService $combat,
        private DefenseBattleReportFormatter $reportFormatter,
    ) {}

    public function load(?RoundPlanetAssignment $assignment): DefenseBattleContext
    {
        if ($assignment === null) {
            return DefenseBattleContext::empty();
        }

        $prepared = $this->combat->prepare($assignment);

        return new DefenseBattleContext(
            layers: $prepared['layers'],
            defensePowerBonus: (int) $prepared['defense_power_bonus'],
            laserDefensePower: (int) $prepared['laser_defense_power'],
            shieldPoolHp: (int) $prepared['shield_pool_hp'],
            defenderLossReduction: (float) $prepared['defender_loss_reduction'],
            lootProtection: (float) $prepared['loot_protection'],
            interceptionResistance: (float) $prepared['interception_resistance'],
            structuresBefore: $prepared['structures_snapshot'],
        );
    }

    /**
     * @param  array<string, mixed>  $balanceSnapshot
     * @return array{extra_attacker_loss_fraction: float, report: array<string, mixed>}
     */
    public function laserRetaliation(
        DefenseBattleContext $context,
        FleetStrikeCombatOutcome $outcome,
        int $attackerPower,
        array $balanceSnapshot,
    ): array {
        return $this->combat->computeLaserRetaliation(
            $context->layers,
            $context->laserDefensePower,
            $outcome,
            $attackerPower,
            $balanceSnapshot,
        );
    }

    /**
     * Shield mitigation, loot protection, structure wear, and unified report payload.
     *
     * @param  array<string, int>  $loot
     * @param  array<string, mixed>  $balanceSnapshot
     * @param  array<string, mixed>  $laserRetaliationReport
     * @return array{
     *     planet_damage: int,
     *     loot: array<string, int>,
     *     defense_layers: array<string, mixed>
     * }
     */
    public function resolveAftermath(
        RoundPlanetAssignment $assignment,
        DefenseBattleContext $context,
        int $incomingPlanetDamage,
        array $loot,
        FleetStrikeCombatOutcome $outcome,
        array $balanceSnapshot,
        array $laserRetaliationReport,
    ): array {
        $mitigated = $this->combat->mitigateIncoming(
            $context->layers,
            $incomingPlanetDamage,
            $loot,
            $outcome,
            $balanceSnapshot,
        );

        $layersAfterMitigation = $this->combat->reloadLayers($assignment);

        $wear = $this->combat->applyBattleWear(
            $assignment,
            $layersAfterMitigation,
            $outcome,
            $balanceSnapshot,
        );

        $structuresAfter = $this->combat->structuresSnapshot(
            $this->combat->reloadLayers($assignment),
        );

        $structureLosses = $this->combat->mergeStructureLossReports(
            $mitigated['report'],
            $wear,
        );

        $defenseLayers = [
            'power_bonus' => $context->defensePowerBonus,
            'laser_defense_power' => $context->laserDefensePower,
            'shield_pool_hp' => $context->shieldPoolHp,
            'loss_reduction' => $context->defenderLossReduction,
            'structures_engaged' => count($context->structuresBefore),
            'structures_before' => $context->structuresBefore,
            'structures_after' => $structuresAfter,
            'mitigation' => $mitigated['report'],
            'laser_retaliation' => $laserRetaliationReport,
            'wear' => $wear,
            'structure_losses' => $structureLosses,
            'summary_lines' => [],
        ];

        $defenseLayers['summary_lines'] = $this->reportFormatter->summaryLines($defenseLayers);

        return [
            'planet_damage' => $mitigated['planet_damage'],
            'loot' => $mitigated['loot'],
            'defense_layers' => $defenseLayers,
        ];
    }
}
