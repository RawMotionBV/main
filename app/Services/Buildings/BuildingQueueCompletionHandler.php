<?php

namespace App\Services\Buildings;

use App\Enums\BuildingQueueAction;
use App\Enums\PlanetBuildingSlotState;
use App\Models\BuildingDefinition;
use App\Models\PlanetBuilding;
use App\Models\PlanetBuildingSlot;
use App\Models\TimedQueueItem;
use App\Models\GameRound;
use App\Models\User;
use App\Services\Season\SeasonalAssetScoreService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BuildingQueueCompletionHandler
{
    public function complete(TimedQueueItem $item): void
    {
        $meta = $item->meta ?? [];
        $slotId = (int) ($meta['slot_id'] ?? 0);
        $definitionId = (int) ($meta['definition_id'] ?? 0);
        $levelTarget = (int) ($meta['level_target'] ?? 1);
        $action = (string) ($meta['action'] ?? BuildingQueueAction::Construct->value);
        $assignmentId = (int) ($meta['round_planet_assignment_id'] ?? 0);
        $planetId = (int) ($meta['planet_id'] ?? 0);

        if ($slotId <= 0 || $definitionId <= 0 || $assignmentId <= 0) {
            return;
        }

        DB::transaction(function () use ($slotId, $definitionId, $levelTarget, $action, $assignmentId, $planetId, $item): void {
            /** @var PlanetBuildingSlot|null $slot */
            $slot = PlanetBuildingSlot::query()->lockForUpdate()->find($slotId);
            if ($slot === null) {
                return;
            }

            $definition = BuildingDefinition::query()->find($definitionId);
            if ($definition === null) {
                return;
            }

            if ($action === BuildingQueueAction::Upgrade->value) {
                $building = PlanetBuilding::query()
                    ->where('planet_building_slot_id', $slot->id)
                    ->lockForUpdate()
                    ->first();

                if ($building === null) {
                    return;
                }

                $building->update([
                    'level' => $levelTarget,
                    'built_at' => now(),
                ]);
            } else {
                PlanetBuilding::query()->updateOrCreate(
                    ['planet_building_slot_id' => $slot->id],
                    [
                        'round_planet_assignment_id' => $assignmentId,
                        'planet_id' => $planetId,
                        'building_definition_id' => $definitionId,
                        'level' => $levelTarget,
                        'built_at' => now(),
                    ],
                );

                $slot->update(['state' => PlanetBuildingSlotState::Occupied]);
            }

            Log::info('building.effect.v1', [
                'definition_key' => $definition->key,
                'level' => $levelTarget,
                'user_id' => $item->user_id,
                'planet_id' => $planetId,
            ]);
        });

        $definition = BuildingDefinition::query()->find($definitionId);
        $user = User::query()->find($item->user_id);
        $roundId = (int) ($item->game_round_id ?? 0);
        $round = $roundId > 0 ? GameRound::query()->find($roundId) : GameRound::active();
        if ($user !== null && $round !== null && $definition !== null) {
            app(SeasonalAssetScoreService::class)->applyBuildingLevelGained(
                $user,
                $round,
                $definition,
                $action === BuildingQueueAction::Upgrade->value ? 1 : max(1, $levelTarget),
            );
        }

        if ($definition !== null && $assignmentId > 0) {
            $assignment = \App\Models\RoundPlanetAssignment::query()->find($assignmentId);
            if ($assignment !== null) {
                app(\App\Services\Defense\PlanetDefenseLayerSyncService::class)->syncForAssignment($assignment);
            }
        }
    }
}
