<?php

namespace App\Services\Buildings;

use App\Models\BuildingDefinition;
use App\Models\GameRound;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use App\Services\Defense\DefenseBuildingCatalog;
use App\Services\Defense\DefenseLayerCatalog;

final class BuildingAvailabilityService
{
    public function __construct(
        private BuildingResearchGate $researchGate,
        private DefenseLayerCatalog $defenseCatalog,
        private DefenseBuildingCatalog $defenseBuildingCatalog,
    ) {}

    /**
     * @return array{
     *     unlocked: bool,
     *     locked_reason: string|null,
     *     missing_research: list<array{key: string, title: string}>,
     *     is_defense: bool,
     *     defense_type: string|null,
     *     defense_meta: array<string, mixed>
     * }
     */
    public function present(
        User $user,
        RoundPlanetAssignment $assignment,
        BuildingDefinition $definition,
        bool $alreadyBuilt,
        ?GameRound $round = null,
    ): array {
        $round ??= GameRound::query()->find($assignment->game_round_id);
        $targetLevel = $alreadyBuilt ? 2 : 1;
        $missing = $this->researchGate->missingResearch($user, $definition, $targetLevel, $round);
        $isDefense = $this->defenseCatalog->isDefenseBuilding($definition);
        $effects = is_array($definition->effects_json) ? $definition->effects_json : [];
        $defenseType = is_array($effects['defense_layer'] ?? null)
            ? (string) ($effects['defense_layer']['type'] ?? null)
            : null;

        $meta = $this->defenseBuildingCatalog->uiMeta($definition);
        if ($isDefense && ($meta['type'] ?? null) !== null) {
            $defenseType = (string) $meta['type'];
        }

        $unlocked = $missing === [];

        return [
            'unlocked' => $unlocked,
            'locked_reason' => $unlocked
                ? null
                : __('Requires research: :list', ['list' => collect($missing)->pluck('title')->join(', ')]),
            'missing_research' => $missing,
            'is_defense' => $isDefense,
            'defense_type' => $defenseType,
            'defense_meta' => $meta,
        ];
    }
}
