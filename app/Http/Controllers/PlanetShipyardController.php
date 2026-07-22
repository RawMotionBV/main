<?php

namespace App\Http\Controllers;

use App\Models\Planet;
use App\Models\RoundPlanetAssignment;
use App\Models\ShipDefinition;
use App\Models\TimedQueueItem;
use App\Services\Shipyard\PlanetShipyardQueueService;
use App\Services\Shipyard\ShipyardPageService;
use App\Services\Shipyard\ShipyardQueuePresenterService;
use App\Services\Tasks\GameTaskManager;
use App\Services\War\SoloPlanetAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanetShipyardController extends Controller
{
    public function redirectPrimary(Request $request, SoloPlanetAssignmentService $assignments): RedirectResponse|View
    {
        $user = $request->user();
        $assignment = $assignments->ensureAssigned($user);

        if ($assignment === null) {
            return view('shipyard.unavailable');
        }

        return redirect()->route('planets.shipyard', $assignment->planet_id);
    }

    public function index(
        Request $request,
        Planet $planet,
        SoloPlanetAssignmentService $assignmentService,
        GameTaskManager $gameTaskManager,
        ShipyardPageService $shipyardPage,
        ShipyardQueuePresenterService $queuePresenter,
    ): View {
        $user = $request->user();
        $gameTaskManager->syncForUser($user);

        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);
        $assignment->load('planet');

        return view('planets.shipyard', [
            'planet' => $planet,
            'assignment' => $assignment,
            'productionQueue' => $queuePresenter->presentForAssignment($user, $assignment),
            'hullOptions' => $shipyardPage->hullOptionsFor($user, $assignment),
            'fleetCount' => $user->ships()->count(),
            'playerResource' => $user->playerResource,
        ]);
    }

    public function store(
        Request $request,
        Planet $planet,
        PlanetShipyardQueueService $queueService,
        SoloPlanetAssignmentService $assignmentService,
    ): RedirectResponse {
        $data = $request->validate([
            'ship_definition_id' => ['required', 'integer', 'exists:ship_definitions,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $user = $request->user();
        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);
        $definition = ShipDefinition::query()->findOrFail((int) $data['ship_definition_id']);

        try {
            $queueService->enqueueProduction(
                $user,
                $assignment,
                $definition,
                (int) ($data['quantity'] ?? 1),
            );
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Ship production queued.'));
    }

    public function cancelQueue(
        Request $request,
        Planet $planet,
        TimedQueueItem $timedQueueItem,
        PlanetShipyardQueueService $queueService,
        SoloPlanetAssignmentService $assignmentService,
    ): RedirectResponse {
        $user = $request->user();
        $this->resolveAssignment($user->id, $planet->id, $assignmentService);

        try {
            $queueService->cancelQueued($user, $timedQueueItem);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Production order cancelled.'));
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
