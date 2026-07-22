<?php

namespace App\Services\Defense;

use App\Models\PlanetDefenseLayer;
use Illuminate\Support\Collection;

/**
 * Loaded planetary defense state for a single fleet strike resolution.
 *
 * @phpstan-type StructureSnapshot array{
 *     layer_key: string,
 *     label: string,
 *     layer_type: string,
 *     level: int,
 *     state: string,
 *     max_hp: int,
 *     current_hp: int,
 *     defense_power: int
 * }
 */
final class DefenseBattleContext
{
    /**
     * @param  Collection<int, PlanetDefenseLayer>  $layers
     * @param  list<StructureSnapshot>  $structuresBefore
     */
    public function __construct(
        public readonly Collection $layers,
        public readonly int $defensePowerBonus,
        public readonly int $laserDefensePower,
        public readonly int $shieldPoolHp,
        public readonly float $defenderLossReduction,
        public readonly float $lootProtection,
        public readonly float $interceptionResistance,
        public readonly array $structuresBefore,
    ) {}

    public static function empty(): self
    {
        return new self(
            layers: collect(),
            defensePowerBonus: 0,
            laserDefensePower: 0,
            shieldPoolHp: 0,
            defenderLossReduction: 0.0,
            lootProtection: 0.0,
            interceptionResistance: 0.0,
            structuresBefore: [],
        );
    }
}
