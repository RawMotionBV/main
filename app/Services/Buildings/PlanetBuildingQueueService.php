<?php

namespace App\Services\Buildings;

use App\Enums\BuildingQueueAction;
use App\Enums\PlanetBuildingSlotState;
use App\Enums\TimedQueueType;
use App\Models\BuildingDefinition;
use App\Models\PlanetBuilding;
use App\Models\PlanetBuildingSlot;
use App\Models\RoundPlanetAssignment;
use App\Enums\TimedQueueStatus;
use App\Models\TimedQueueItem;
use App\Enums\SeasonEntityType;
use App\Models\GameRound;
use App\Models\User;
use App\Services\Queues\TimedQueueService;
use App\Services\Season\SeasonUnlockService;
use Illuminate\Validation\ValidationException;

class PlanetBuildingQueueService
{
    public function __construct(
        private readonly BuildingDefinitionCatalog $catalog,
        private readonly TimedQueueService $timedQueue,
        private readonly SeasonUnlockService $seasonUnlocks,
        private readonly BuildingResearchGate $researchGate,
    ) {}

    public function enqueueConstruct(
        User $user,
        RoundPlanetAssignment $assignment,
        PlanetBuildingSlot $slot,
        BuildingDefinition $definition,
    ): TimedQueueItem {
        $this->assertAssignmentOwnership($user, $assignment);
        $this->assertSlotBelongs($assignment, $slot);

        if ($slot->state !== PlanetBuildingSlotState::Empty) {
            throw ValidationException::withMessages([
                'slot' => __('This slot is not available for construction.'),
            ]);
        }

        $this->assertDefinitionAvailableOnPlanet($assignment, $definition, null);
        $round = GameRound::query()->find($assignment->game_round_id);
        if ($round !== null) {
            $this->seasonUnlocks->assertCanUseEntity(
                $user,
                $round,
                SeasonEntityType::BuildingDefinition,
                $definition->id,
                'building',
            );
        }
        $this->assertNotAlreadyQueuedForDefinition($user, $assignment, $definition);
        $this->assertPrerequisites($assignment, $definition, 1);
        $this->researchGate->assertResearchMet($user, $definition, 1, $round);

        $costs = $this->catalog->costForLevel($definition, 1);
        $duration = $this->catalog->buildSecondsForLevel($definition, 1);

        $meta = $this->baseMeta($assignment, $slot, $definition, BuildingQueueAction::Construct, 1);

        return $this->timedQueue->enqueueBuilding(
            $user,
            $definition->key,
            $costs,
            $duration,
            $meta,
            $assignment->game_round_id,
        );
    }

    public function enqueueUpgrade(
        User $user,
        RoundPlanetAssignment $assignment,
        PlanetBuildingSlot $slot,
        BuildingDefinition $definition,
    ): TimedQueueItem {
        $this->assertAssignmentOwnership($user, $assignment);
        $this->assertSlotBelongs($assignment, $slot);

        if ($slot->state !== PlanetBuildingSlotState::Occupied) {
            throw ValidationException::withMessages([
                'slot' => __('Only occupied slots can be upgraded.'),
            ]);
        }

        $building = PlanetBuilding::query()
            ->where('planet_building_slot_id', $slot->id)
            ->first();

        if ($building === null || (int) $building->building_definition_id !== (int) $definition->id) {
            throw ValidationException::withMessages([
                'building' => __('Building mismatch for this slot.'),
            ]);
        }

        $targetLevel = $building->level + 1;
        if ($targetLevel > $definition->max_level) {
            throw ValidationException::withMessages([
                'level' => __('Maximum level reached.'),
            ]);
        }

        $this->assertPrerequisites($assignment, $definition, $targetLevel);
        $round = GameRound::query()->find($assignment->game_round_id);
        $this->researchGate->assertResearchMet($user, $definition, $targetLevel, $round);

        $costs = $this->catalog->costForLevel($definition, $targetLevel);
        $duration = $this->catalog->buildSecondsForLevel($definition, $targetLevel);

        $meta = $this->baseMeta($assignment, $slot, $definition, BuildingQueueAction::Upgrade, $targetLevel);

        return $this->timedQueue->enqueueBuilding(
            $user,
            $definition->key,
            $costs,
            $duration,
            $meta,
            $assignment->game_round_id,
        );
    }

    public function cancelQueued(User $user, TimedQueueItem $item): void
    {
        if ($item->queue_type !== TimedQueueType::Building) {
            throw ValidationException::withMessages([
                'queue' => __('Invalid queue item type.'),
            ]);
        }

        if ($item->status !== TimedQueueStatus::Queued) {
            throw ValidationException::withMessages([
                'queue' => __('Only queued items can be cancelled.'),
            ]);
        }

        $this->timedQueue->cancel($user, $item);
    }

    private function assertAssignmentOwnership(User $user, RoundPlanetAssignment $assignment): void
    {
        if ((int) $assignment->user_id !== (int) $user->id) {
            throw ValidationException::withMessages([
                'planet' => __('You are not assigned to this planet.'),
            ]);
        }
    }

    private function assertSlotBelongs(RoundPlanetAssignment $assignment, PlanetBuildingSlot $slot): void
    {
        if ((int) $slot->round_planet_assignment_id !== (int) $assignment->id) {
            throw ValidationException::withMessages([
                'slot' => __('Slot does not belong to this planet assignment.'),
            ]);
        }
    }

    private function assertDefinitionAvailableOnPlanet(
        RoundPlanetAssignment $assignment,
        BuildingDefinition $definition,
        ?int $exceptBuildingId,
    ): void {
        $exists = PlanetBuilding::query()
            ->where('round_planet_assignment_id', $assignment->id)
            ->where('building_definition_id', $definition->id)
            ->when($exceptBuildingId !== null, fn ($q) => $q->where('id', '!=', $exceptBuildingId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'building' => __('Only one :name per planet is allowed.', ['name' => $definition->name]),
            ]);
        }
    }

    private function assertNotAlreadyQueuedForDefinition(
        User $user,
        RoundPlanetAssignment $assignment,
        BuildingDefinition $definition,
    ): void {
        $scope = 'assignment:'.$assignment->id;
        $pending = TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('queue_type', TimedQueueType::Building)
            ->whereIn('status', [TimedQueueStatus::Queued, TimedQueueStatus::Active])
            ->where('meta->planet_scope', $scope)
            ->where('meta->definition_id', $definition->id)
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages([
                'building' => __('This building is already in the construction queue.'),
            ]);
        }
    }

    private function assertPrerequisites(RoundPlanetAssignment $assignment, BuildingDefinition $definition, int $targetLevel): void
    {
        $prerequisites = $definition->prerequisites ?? [];
        $requiredBuildings = $prerequisites['buildings'] ?? [];
        if (! is_array($requiredBuildings) || $requiredBuildings === []) {
            return;
        }

        $built = PlanetBuilding::query()
            ->where('round_planet_assignment_id', $assignment->id)
            ->with('definition')
            ->get()
            ->keyBy(fn (PlanetBuilding $b) => $b->definition?->key);

        foreach ($requiredBuildings as $key => $minLevel) {
            $builtLevel = $built->get($key)?->level ?? 0;
            if ($builtLevel < (int) $minLevel) {
                throw ValidationException::withMessages([
                    'prerequisites' => __('Prerequisites not met for :building.', ['building' => $definition->name]),
                ]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function baseMeta(
        RoundPlanetAssignment $assignment,
        PlanetBuildingSlot $slot,
        BuildingDefinition $definition,
        BuildingQueueAction $action,
        int $levelTarget,
    ): array {
        $scope = 'assignment:'.$assignment->id;

        return [
            'slot_id' => $slot->id,
            'slot_index' => $slot->slot_index,
            'action' => $action->value,
            'definition_id' => $definition->id,
            'level_target' => $levelTarget,
            'round_planet_assignment_id' => $assignment->id,
            'planet_id' => $assignment->planet_id,
            'planet_scope' => $scope,
            'title' => $this->queueTitle($definition->name, $action, $levelTarget),
        ];
    }

    private function queueTitle(string $buildingName, BuildingQueueAction $action, int $levelTarget): string
    {
        return match ($action) {
            BuildingQueueAction::Upgrade => __('Upgrade :name to L:level', ['name' => $buildingName, 'level' => $levelTarget]),
            BuildingQueueAction::Construct => __('Construct :name (L:level)', ['name' => $buildingName, 'level' => $levelTarget]),
        };
    }
}
