<?php

namespace App\Services\Buildings;

use App\Enums\BuildingQueueAction;
use App\Enums\PlanetBuildingSlotState;
use App\Enums\TimedQueueType;
use App\Models\PlanetBuilding;
use App\Models\PlanetBuildingSlot;
use App\Models\TimedQueueItem;

final class BuildingQueueActivationService
{
    public function canActivate(TimedQueueItem $item): bool
    {
        if ($item->queue_type !== TimedQueueType::Building) {
            return true;
        }

        $meta = $item->meta ?? [];
        $slotId = (int) ($meta['slot_id'] ?? 0);
        $definitionId = (int) ($meta['definition_id'] ?? 0);
        $levelTarget = (int) ($meta['level_target'] ?? 1);
        $action = (string) ($meta['action'] ?? BuildingQueueAction::Construct->value);
        $assignmentId = (int) ($meta['round_planet_assignment_id'] ?? 0);

        if ($slotId <= 0 || $definitionId <= 0 || $assignmentId <= 0) {
            return false;
        }

        $slot = PlanetBuildingSlot::query()->find($slotId);
        if ($slot === null || (int) $slot->round_planet_assignment_id !== $assignmentId) {
            return false;
        }

        if ($action === BuildingQueueAction::Upgrade->value) {
            if ($slot->state !== PlanetBuildingSlotState::Occupied) {
                return false;
            }

            $building = PlanetBuilding::query()
                ->where('planet_building_slot_id', $slot->id)
                ->where('building_definition_id', $definitionId)
                ->first();

            return $building !== null && (int) $building->level === $levelTarget - 1;
        }

        return $slot->state === PlanetBuildingSlotState::Empty
            && ! PlanetBuilding::query()->where('planet_building_slot_id', $slot->id)->exists();
    }
}
