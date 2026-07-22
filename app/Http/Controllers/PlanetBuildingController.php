<?php

namespace App\Http\Controllers;

use App\Models\BuildingDefinition;
use App\Models\Planet;
use App\Models\RoundPlanetAssignment;
use App\Models\TimedQueueItem;
use App\Services\Balance\GameBalanceService;
use App\Services\Buildings\BuildingAvailabilityService;
use App\Services\Buildings\BuildingDefinitionCatalog;
use App\Services\Buildings\BuildingQueuePresenterService;
use App\Services\Buildings\PlanetBuildingQueueService;
use App\Services\Buildings\PlanetBuildingSlotService;
use App\Services\Defense\PlanetDefensePageService;
use App\Services\Economy\ResourceProductionService;
use App\Services\Tasks\GameTaskManager;
use App\Services\War\SoloPlanetAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanetBuildingController extends Controller
{
    public function redirectPrimary(Request $request, SoloPlanetAssignmentService $assignments): RedirectResponse|View
    {
        $assignment = $assignments->ensureAssigned($request->user());

        if ($assignment === null) {
            return view('buildings.unavailable');
        }

        return redirect()->route('planets.buildings', $assignment->planet_id);
    }

    public function index(
        Request $request,
        Planet $planet,
        SoloPlanetAssignmentService $assignmentService,
        PlanetBuildingSlotService $slotService,
        GameTaskManager $gameTaskManager,
        BuildingDefinitionCatalog $catalog,
        BuildingQueuePresenterService $buildingQueuePresenter,
        GameBalanceService $balance,
        PlanetDefensePageService $defensePage,
        BuildingAvailabilityService $availability,
        ResourceProductionService $resourceProduction,
    ): View {
        $user = $request->user();
        $gameTaskManager->syncForUser($user);

        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);
        $slotService->ensureSlots($assignment);
        $slots = $assignment->buildingSlots()
            ->with(['building.definition'])
            ->orderBy('slot_index')
            ->get();

        $definitions = BuildingDefinition::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $scopeMeta = ['planet_scope' => 'assignment:'.$assignment->id];
        $constructionQueue = $buildingQueuePresenter->presentForAssignment($user, $assignment);
        $resourceTelemetry = $resourceProduction->telemetryForUser($user);

        $siloBuilding = $assignment->buildings()
            ->whereHas('definition', fn ($query) => $query->where('key', 'resource_silo'))
            ->with('definition')
            ->first();

        $definitionCards = $definitions->map(function (BuildingDefinition $definition) use ($catalog, $assignment, $user, $availability) {
            $levelOneCost = $catalog->costForLevel($definition, 1);
            $levelOneSeconds = $catalog->buildSecondsForLevel($definition, 1);
            $alreadyBuilt = $assignment->buildings()
                ->where('building_definition_id', $definition->id)
                ->exists();

            return [
                'definition' => $definition,
                'level_one_cost' => $levelOneCost,
                'level_one_seconds' => $levelOneSeconds,
                'already_built' => $alreadyBuilt,
                'availability' => $availability->present($user, $assignment, $definition, $alreadyBuilt),
            ];
        });

        return view('planets.buildings', [
            'planet' => $planet->load('sector'),
            'assignment' => $assignment,
            'slots' => $slots,
            'definitions' => $definitionCards,
            'defense' => $defensePage->present($assignment),
            'constructionQueue' => $constructionQueue,
            'playerResource' => $user->playerResource,
            'storageCaps' => $resourceTelemetry['caps'],
            'siloBuilding' => $siloBuilding,
            'slotDefaults' => $balance->get('planet_slot_defaults', ['unlocked' => 4, 'locked' => 2]),
        ]);
    }

    public function construct(
        Request $request,
        Planet $planet,
        PlanetBuildingQueueService $queueService,
        SoloPlanetAssignmentService $assignmentService,
    ): RedirectResponse {
        $user = $request->user();
        $data = $request->validate([
            'slot_id' => ['required', 'integer', 'exists:planet_building_slots,id'],
            'building_definition_id' => ['required', 'integer', 'exists:building_definitions,id'],
        ]);

        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);
        $slot = $assignment->buildingSlots()->findOrFail($data['slot_id']);
        $definition = BuildingDefinition::query()->where('is_active', true)->findOrFail($data['building_definition_id']);

        $item = $queueService->enqueueConstruct($user, $assignment, $slot, $definition);

        $message = $item->status === \App\Enums\TimedQueueStatus::Active
            ? __('Construction started.')
            : __('Construction added to queue.');

        return back()->with('status', $message);
    }

    public function upgrade(
        Request $request,
        Planet $planet,
        PlanetBuildingQueueService $queueService,
        SoloPlanetAssignmentService $assignmentService,
    ): RedirectResponse {
        $user = $request->user();
        $data = $request->validate([
            'slot_id' => ['required', 'integer', 'exists:planet_building_slots,id'],
        ]);

        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);
        $slot = $assignment->buildingSlots()->with('building.definition')->findOrFail($data['slot_id']);
        $definition = $slot->building?->definition;

        if ($definition === null) {
            return back()->withErrors(['slot' => __('No building in this slot.')]);
        }

        $item = $queueService->enqueueUpgrade($user, $assignment, $slot, $definition);

        $message = $item->status === \App\Enums\TimedQueueStatus::Active
            ? __('Upgrade started.')
            : __('Upgrade added to queue.');

        return back()->with('status', $message);
    }

    public function cancelQueue(
        Request $request,
        Planet $planet,
        TimedQueueItem $timedQueueItem,
        PlanetBuildingQueueService $queueService,
        SoloPlanetAssignmentService $assignmentService,
    ): RedirectResponse {
        $user = $request->user();
        $this->resolveAssignment($user->id, $planet->id, $assignmentService);

        $queueService->cancelQueued($user, $timedQueueItem);

        return back()->with('status', __('Queue item cancelled and resources refunded.'));
    }

    private function resolveAssignment(
        int $userId,
        int $planetId,
        SoloPlanetAssignmentService $assignmentService,
    ): RoundPlanetAssignment {
        $assignment = RoundPlanetAssignment::query()
            ->where('user_id', $userId)
            ->where('planet_id', $planetId)
            ->first();

        if ($assignment === null) {
            $user = \App\Models\User::query()->findOrFail($userId);
            $assignment = $assignmentService->ensureAssigned($user);
        }

        if ($assignment === null || (int) $assignment->planet_id !== $planetId) {
            abort(403, __('You are not assigned to this planet.'));
        }

        return $assignment;
    }
}
