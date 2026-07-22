<?php

namespace App\Http\Controllers;

use App\Models\GameRound;
use App\Models\ShipDefinition;
use App\Models\TimedQueueItem;
use App\Services\Shipyard\PlanetShipyardQueueService;
use App\Services\War\SoloPlanetAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Legacy routes under /queues/shipyard — redirect reads; writes target primary planet shipyard.
 */
class ShipyardQueueController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('shipyard.index');
    }

    public function store(
        Request $request,
        SoloPlanetAssignmentService $assignments,
        PlanetShipyardQueueService $queueService,
    ): RedirectResponse {
        $data = $request->validate([
            'ship_definition_id' => ['required', 'integer', 'exists:ship_definitions,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $user = $request->user();
        $assignment = $assignments->ensureAssigned($user, GameRound::active());
        if ($assignment === null) {
            return back()->withErrors(['shipyard' => __('No planet assignment for ship production.')]);
        }

        $definition = ShipDefinition::query()->findOrFail((int) $data['ship_definition_id']);

        try {
            $queueService->enqueueProduction(
                $user,
                $assignment,
                $definition,
                (int) ($data['quantity'] ?? 1),
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()->route('planets.shipyard', $assignment->planet_id)
            ->with('status', __('Ship production queued.'));
    }

    public function destroy(
        Request $request,
        TimedQueueItem $timedQueueItem,
        PlanetShipyardQueueService $queueService,
    ): RedirectResponse {
        try {
            $queueService->cancelQueued($request->user(), $timedQueueItem);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        $planetId = (int) ($timedQueueItem->meta['planet_id'] ?? 0);

        return $planetId > 0
            ? redirect()->route('planets.shipyard', $planetId)->with('status', __('Production order cancelled.'))
            : back()->with('status', __('Production order cancelled.'));
    }
}
