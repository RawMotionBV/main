<?php

namespace App\Services\Defense;

use App\Models\BuildingDefinition;
use App\Models\PlanetBuilding;

/**
 * Combat layer resolution for constructed defense buildings (delegates to DefenseBuildingCatalog).
 */
final class DefenseLayerCatalog
{
    public function __construct(
        private DefenseBuildingCatalog $buildings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function statsForBuilding(PlanetBuilding $building): array
    {
        return $this->buildings->combatStatsForPlanetBuilding($building);
    }

    public function isDefenseBuilding(BuildingDefinition $definition): bool
    {
        return $this->buildings->isDefenseBuilding($definition);
    }
}
