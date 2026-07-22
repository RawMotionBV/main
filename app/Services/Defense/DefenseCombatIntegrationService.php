<?php

namespace App\Services\Defense;

use App\Enums\DefenseLayerState;
use App\Enums\DefenseLayerType;
use App\Enums\FleetStrikeCombatOutcome;
use App\Models\PlanetDefenseLayer;
use App\Models\RoundPlanetAssignment;
use Illuminate\Support\Collection;

/**
 * Resolves shield absorption, laser retaliation, defense bonuses, and post-battle layer damage.
 */
final class DefenseCombatIntegrationService
{
    public function __construct(
        private PlanetDefenseLayerSyncService $sync,
        private DefenseLayerRechargeService $recharge,
    ) {}

    /**
     * @return array{
     *     layers: Collection<int, PlanetDefenseLayer>,
     *     defense_power_bonus: int,
     *     laser_defense_power: int,
     *     shield_pool_hp: int,
     *     defender_loss_reduction: float,
     *     loot_protection: float,
     *     interception_resistance: float,
     *     structures_snapshot: list<array<string, mixed>>
     * }
     */
    public function prepare(RoundPlanetAssignment $assignment): array
    {
        $layers = $this->sync->syncForAssignment($assignment);

        $defensePower = 0;
        $laserPower = 0;
        $shieldPool = 0;
        $lossReduction = 0.0;
        $lootProtection = 0.0;
        $interceptionResistance = 0.0;

        foreach ($layers as $layer) {
            if (! $layer->state->contributesToCombat()) {
                continue;
            }

            $stats = is_array($layer->combat_stats) ? $layer->combat_stats : [];
            $power = (int) ($stats['defense_power'] ?? 0);
            $defensePower += $power;

            if ($this->isLaserLayerType($layer->layer_type)) {
                $laserPower += $power;
            }

            if ($layer->layer_type->absorbsFirst()) {
                $shieldPool += $layer->current_hp;
            }

            $lossReduction = max($lossReduction, (float) ($stats['defender_loss_reduction'] ?? 0));
            $lootProtection = max($lootProtection, (float) ($stats['loot_block_percent'] ?? 0));
            $interceptionResistance = max($interceptionResistance, (float) ($stats['interception_resistance'] ?? 0));
        }

        return [
            'layers' => $layers,
            'defense_power_bonus' => $defensePower,
            'laser_defense_power' => $laserPower,
            'shield_pool_hp' => $shieldPool,
            'defender_loss_reduction' => min(0.75, $lossReduction),
            'loot_protection' => min(0.9, $lootProtection),
            'interception_resistance' => min(0.5, $interceptionResistance),
            'structures_snapshot' => $this->structuresSnapshot($layers),
        ];
    }

    /**
     * @return Collection<int, PlanetDefenseLayer>
     */
    public function reloadLayers(RoundPlanetAssignment $assignment): Collection
    {
        return $this->sync->activeLayers($assignment);
    }

    /**
     * @param  Collection<int, PlanetDefenseLayer>  $layers
     * @param  array<string, mixed>  $balanceSnapshot
     * @return array{extra_attacker_loss_fraction: float, report: array<string, mixed>}
     */
    public function computeLaserRetaliation(
        Collection $layers,
        int $laserDefensePower,
        FleetStrikeCombatOutcome $outcome,
        int $attackerPower,
        array $balanceSnapshot,
    ): array {
        $report = [
            'laser_defense_power' => $laserDefensePower,
            'extra_attacker_loss_fraction' => 0.0,
            'extra_attacker_loss_percent' => 0.0,
            'layers' => [],
        ];

        if ($laserDefensePower <= 0 || $attackerPower <= 0) {
            return ['extra_attacker_loss_fraction' => 0.0, 'report' => $report];
        }

        if ($outcome === FleetStrikeCombatOutcome::Retreat) {
            return ['extra_attacker_loss_fraction' => 0.0, 'report' => $report];
        }

        $outcomeKey = match ($outcome) {
            FleetStrikeCombatOutcome::Win => 'war.planet_defense.laser_retaliation_on_attacker_win',
            FleetStrikeCombatOutcome::Draw => 'war.planet_defense.laser_retaliation_on_draw',
            FleetStrikeCombatOutcome::Loss => 'war.planet_defense.laser_retaliation_on_defender_win',
            default => 'war.planet_defense.laser_retaliation_on_draw',
        };

        $outcomeScale = (float) $this->balanceValue($outcomeKey, $balanceSnapshot, 0.05);
        $perHundred = (float) $this->balanceValue('war.planet_defense.laser_retaliation_per_100_power', $balanceSnapshot, 0.015);
        $cap = (float) $this->balanceValue('war.planet_defense.laser_retaliation_cap_fraction', $balanceSnapshot, 0.35);

        $raw = ($laserDefensePower / 100) * $perHundred * max(0.0, $outcomeScale);
        $fraction = min($cap, max(0.0, $raw));

        foreach ($layers as $layer) {
            if (! $layer->state->contributesToCombat() || ! $this->isLaserLayerType($layer->layer_type)) {
                continue;
            }
            $stats = is_array($layer->combat_stats) ? $layer->combat_stats : [];
            $report['layers'][] = [
                'layer_key' => $layer->layer_key,
                'defense_power' => (int) ($stats['defense_power'] ?? 0),
            ];
        }

        $report['extra_attacker_loss_fraction'] = $fraction;
        $report['extra_attacker_loss_percent'] = round($fraction * 100, 2);

        return [
            'extra_attacker_loss_fraction' => $fraction,
            'report' => $report,
        ];
    }

    /**
     * @param  Collection<int, PlanetDefenseLayer>  $layers
     * @param  array<string, int>  $loot
     * @param  array<string, mixed>  $balanceSnapshot
     * @return array{
     *     planet_damage: int,
     *     loot: array<string, int>,
     *     report: array<string, mixed>
     * }
     */
    public function mitigateIncoming(
        Collection $layers,
        int $planetDamage,
        array $loot,
        FleetStrikeCombatOutcome $outcome,
        array $balanceSnapshot = [],
    ): array {
        $incoming = $planetDamage;
        $report = [
            'shield_absorbed' => 0,
            'planet_damage_incoming' => $incoming,
            'planet_damage_blocked' => 0,
            'planet_damage_after' => $incoming,
            'loot_blocked' => [],
            'layers' => [],
        ];

        if ($outcome !== FleetStrikeCombatOutcome::Win && $outcome !== FleetStrikeCombatOutcome::Draw) {
            $report['planet_damage_after'] = $planetDamage;

            return [
                'planet_damage' => $planetDamage,
                'loot' => $loot,
                'report' => $report,
            ];
        }

        $absorbMultiplier = (float) $this->balanceValue('war.planet_defense.shield_absorb_multiplier', $balanceSnapshot, 1.0);

        $remainingDamage = $planetDamage;
        $shieldLayers = $layers->filter(fn (PlanetDefenseLayer $l) => $l->layer_type->absorbsFirst() && $l->state->contributesToCombat());

        foreach ($shieldLayers as $layer) {
            if ($remainingDamage <= 0) {
                break;
            }

            $stats = is_array($layer->combat_stats) ? $layer->combat_stats : [];
            $absorbPct = (float) ($stats['shield_absorb_percent'] ?? 0) * $absorbMultiplier;
            if ($absorbPct <= 0) {
                continue;
            }

            $absorbCap = (int) floor($remainingDamage * $absorbPct);
            $absorbed = min($absorbCap, $layer->current_hp);
            if ($absorbed <= 0) {
                continue;
            }

            $layer->current_hp = max(0, $layer->current_hp - $absorbed);
            $remainingDamage -= $absorbed;
            $report['shield_absorbed'] += $absorbed;
            $report['layers'][] = [
                'layer_key' => $layer->layer_key,
                'layer_type' => $layer->layer_type->value,
                'role' => 'shield_absorb',
                'absorbed' => $absorbed,
                'hp_remaining' => $layer->current_hp,
                'state' => $layer->state->value,
            ];

            $this->refreshLayerState($layer);
            $layer->save();
        }

        $report['planet_damage_blocked'] = max(0, $incoming - max(0, $remainingDamage));
        $report['planet_damage_after'] = max(0, $remainingDamage);

        $lootProtection = 0.0;
        foreach ($layers as $layer) {
            if (! $layer->state->contributesToCombat()) {
                continue;
            }
            $stats = is_array($layer->combat_stats) ? $layer->combat_stats : [];
            $lootProtection = max($lootProtection, (float) ($stats['loot_block_percent'] ?? 0));
        }

        if ($loot !== [] && $lootProtection > 0) {
            foreach ($loot as $resource => $amount) {
                $block = (int) floor($amount * $lootProtection);
                if ($block > 0) {
                    $loot[$resource] = max(0, $amount - $block);
                    $report['loot_blocked'][$resource] = $block;
                }
            }
        }

        return [
            'planet_damage' => max(0, $remainingDamage),
            'loot' => array_filter($loot),
            'report' => $report,
        ];
    }

    /**
     * @param  Collection<int, PlanetDefenseLayer>  $layers
     * @param  array<string, mixed>  $balanceSnapshot
     * @return array<string, mixed>
     */
    public function applyBattleWear(
        RoundPlanetAssignment $assignment,
        Collection $layers,
        FleetStrikeCombatOutcome $outcome,
        array $balanceSnapshot = [],
    ): array {
        $fraction = $this->layerDamageFraction($outcome, $balanceSnapshot);

        $changes = [];

        foreach ($layers as $layer) {
            if ($layer->state === DefenseLayerState::Destroyed) {
                continue;
            }

            if ($layer->layer_type->absorbsFirst()) {
                continue;
            }

            $damage = max(1, (int) floor($layer->max_hp * $fraction));
            if ($layer->layer_type === DefenseLayerType::Station) {
                $damage = (int) floor($damage * 0.7);
            }

            $before = $layer->current_hp;
            $layer->current_hp = max(0, $layer->current_hp - $damage);
            $this->refreshLayerState($layer);
            $layer->save();

            if ($layer->state === DefenseLayerState::Depleted && $layer->layer_type->absorbsFirst()) {
                $this->recharge->schedule($layer->fresh(), $assignment);
            }

            $changes[] = [
                'layer_key' => $layer->layer_key,
                'layer_type' => $layer->layer_type->value,
                'hp_before' => $before,
                'hp_after' => $layer->current_hp,
                'state' => $layer->state->value,
                'state_label' => $layer->state->label(),
            ];
        }

        return ['layer_changes' => $changes];
    }

    /**
     * @param  Collection<int, PlanetDefenseLayer>  $layers
     * @return list<array<string, mixed>>
     */
    public function structuresSnapshot(Collection $layers): array
    {
        $out = [];

        foreach ($layers as $layer) {
            $layer->loadMissing('building.definition');
            $stats = is_array($layer->combat_stats) ? $layer->combat_stats : [];
            $out[] = [
                'layer_key' => $layer->layer_key,
                'label' => $layer->building?->definition?->name ?? $layer->layer_key,
                'layer_type' => $layer->layer_type->value,
                'level' => $layer->level,
                'state' => $layer->state->value,
                'state_label' => $layer->state->label(),
                'max_hp' => $layer->max_hp,
                'current_hp' => $layer->current_hp,
                'defense_power' => (int) ($stats['defense_power'] ?? 0),
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $mitigationReport
     * @param  array<string, mixed>  $wearReport
     * @return list<array<string, mixed>>
     */
    public function mergeStructureLossReports(array $mitigationReport, array $wearReport): array
    {
        $losses = [];

        foreach ($mitigationReport['layers'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $losses[] = array_merge($row, ['source' => 'shield_absorb']);
        }

        foreach ($wearReport['layer_changes'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $losses[] = array_merge($row, ['source' => 'battle_wear']);
        }

        return $losses;
    }

    private function refreshLayerState(PlanetDefenseLayer $layer): void
    {
        if ($layer->current_hp <= 0) {
            $layer->state = $layer->layer_type->absorbsFirst()
                ? DefenseLayerState::Depleted
                : DefenseLayerState::Destroyed;

            return;
        }

        $ratio = $layer->current_hp / max(1, $layer->max_hp);
        $layer->state = $ratio >= 0.55
            ? DefenseLayerState::Active
            : DefenseLayerState::Damaged;
    }

    private function isLaserLayerType(DefenseLayerType $type): bool
    {
        return in_array($type, [DefenseLayerType::Turret, DefenseLayerType::Station, DefenseLayerType::Orbital], true);
    }

    private function layerDamageFraction(FleetStrikeCombatOutcome $outcome, array $balanceSnapshot): float
    {
        $key = match ($outcome) {
            FleetStrikeCombatOutcome::Win => 'war.planet_defense.layer_damage_attacker_win',
            FleetStrikeCombatOutcome::Loss => 'war.planet_defense.layer_damage_attacker_loss',
            default => 'war.planet_defense.layer_damage_draw',
        };

        $fromBalance = $this->balanceValue($key, $balanceSnapshot, null);
        if ($fromBalance !== null) {
            return (float) $fromBalance;
        }

        $legacyKey = match ($outcome) {
            FleetStrikeCombatOutcome::Win => 'attacker_win',
            FleetStrikeCombatOutcome::Loss => 'attacker_loss',
            default => 'draw',
        };

        return (float) config('planet_defense.layer_damage_fraction.'.$legacyKey, 0.25);
    }

    private function balanceValue(string $key, array $balanceSnapshot, mixed $default): mixed
    {
        if (array_key_exists($key, $balanceSnapshot)) {
            $entry = $balanceSnapshot[$key];
            if (is_array($entry) && array_key_exists('v', $entry)) {
                return $entry['v'];
            }

            return $entry;
        }

        return $default;
    }
}
