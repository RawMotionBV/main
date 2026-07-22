<?php

namespace App\Services\Season;

use App\Enums\SeasonEntityType;
use App\Models\BuildingDefinition;
use App\Models\GameRound;
use App\Models\PlanetBuilding;
use App\Models\PlayerResearch;
use App\Models\PlayerResource;
use App\Models\ResearchDefinition;
use App\Models\RoundPlanetAssignment;
use App\Models\Ship;
use App\Models\ShipDefinition;
use App\Models\User;
use App\Services\War\PlayerRoundScoreService;

final class SeasonalAssetScoreService
{
    public function __construct(
        private SeasonEntityPointService $entityPoints,
    ) {}

    public function computeAssetPoints(User $user, ?GameRound $round = null): int
    {
        $total = 0;

        foreach ($user->ships()->get() as $ship) {
            $defId = ShipDefinition::query()->where('ship_class', $ship->ship_class)->value('id');
            if ($defId) {
                $total += $this->entityPoints->pointsFor(SeasonEntityType::ShipDefinition, (int) $defId);
            } else {
                $total += $this->entityPoints->pointsFor(SeasonEntityType::ShipInstance, null, $ship->ship_class);
            }
        }

        if ($round !== null) {
            $assignmentIds = RoundPlanetAssignment::query()
                ->where('user_id', $user->id)
                ->where('game_round_id', $round->id)
                ->pluck('id');

            PlanetBuilding::query()
                ->whereIn('round_planet_assignment_id', $assignmentIds)
                ->with('definition')
                ->each(function (PlanetBuilding $building) use (&$total): void {
                    $def = $building->definition;
                    if ($def instanceof BuildingDefinition) {
                        $total += $this->entityPoints->pointsFor(
                            SeasonEntityType::BuildingDefinition,
                            $def->id,
                            null,
                            (int) $building->level,
                        );
                    }
                });
        }

        PlayerResearch::query()->where('user_id', $user->id)->each(function (PlayerResearch $row) use (&$total): void {
            $defId = ResearchDefinition::query()->where('key', $row->research_key)->value('id');
            if ($defId) {
                $total += $this->entityPoints->pointsFor(
                    SeasonEntityType::ResearchDefinition,
                    (int) $defId,
                    $row->research_key,
                    (int) $row->level,
                );
            }
        });

        $resources = PlayerResource::query()->where('user_id', $user->id)->first();
        if ($resources !== null) {
            foreach (['credits', 'iron', 'crystal', 'gas'] as $key) {
                $amount = (int) ($resources->{$key} ?? 0);
                if ($amount <= 0) {
                    continue;
                }
                $perUnit = $this->entityPoints->pointsFor(SeasonEntityType::Resource, null, $key, 1);
                if ($perUnit > 0) {
                    $total += (int) floor($amount * $perUnit);
                }
            }
        }

        return max(0, $total);
    }

    /**
     * Apply immediate score loss when a ship is destroyed (combat / war).
     */
    public function applyShipDestroyed(User $user, GameRound $round, Ship $ship, string $context, ?int $battleId = null): void
    {
        $defId = ShipDefinition::query()->where('ship_class', $ship->ship_class)->value('id');
        $loss = $defId
            ? $this->entityPoints->pointsFor(SeasonEntityType::ShipDefinition, (int) $defId)
            : $this->entityPoints->pointsFor(SeasonEntityType::ShipInstance, null, $ship->ship_class);

        if ($loss <= 0) {
            $loss = (int) config('galactic.war.scoring.default_ship_loss_points', 20);
        }

        app(PlayerRoundScoreService::class)->applyDelta(
            $user,
            $round,
            -$loss,
            'ship_destroyed',
            [
                'ship_id' => $ship->id,
                'ship_class' => $ship->ship_class,
                'context' => $context,
                'battle_id' => $battleId,
                'points_lost' => $loss,
            ],
        );
    }

    /**
     * Grant points when a building level is added (construct / upgrade complete).
     */
    public function applyBuildingLevelGained(User $user, GameRound $round, BuildingDefinition $definition, int $levelGained = 1): void
    {
        $gain = $this->entityPoints->pointsFor(
            SeasonEntityType::BuildingDefinition,
            $definition->id,
            null,
            max(1, $levelGained),
        );

        if ($gain === 0) {
            return;
        }

        app(PlayerRoundScoreService::class)->applyDelta($user, $round, $gain, 'building_progress', [
            'building_definition_id' => $definition->id,
            'level_gained' => $levelGained,
        ]);
    }
}
