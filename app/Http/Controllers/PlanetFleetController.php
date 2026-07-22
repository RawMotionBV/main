<?php

namespace App\Http\Controllers;

use App\Enums\FleetIntendedRole;
use App\Models\Fleet;
use App\Models\Planet;
use App\Models\RoundPlanetAssignment;
use App\Services\Fleet\FleetManagementService;
use App\Services\Fleet\FleetPageService;
use App\Services\War\SoloPlanetAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanetFleetController extends Controller
{
    public function redirectPrimary(Request $request, SoloPlanetAssignmentService $assignments): RedirectResponse|View
    {
        $assignment = $assignments->ensureAssigned($request->user());

        if ($assignment === null) {
            return view('fleet.unavailable');
        }

        return redirect()->route('planets.fleets', $assignment->planet_id);
    }

    public function index(
        Request $request,
        Planet $planet,
        SoloPlanetAssignmentService $assignmentService,
        FleetPageService $fleetPage,
    ): View {
        $user = $request->user();
        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);

        return view('planets.fleets', [
            'fleetView' => $fleetPage->present($user, $assignment),
            'roleOptions' => FleetIntendedRole::cases(),
        ]);
    }

    public function storeFleet(
        Request $request,
        Planet $planet,
        FleetManagementService $fleetService,
        SoloPlanetAssignmentService $assignmentService,
    ): RedirectResponse {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'intended_role' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $this->resolveAssignment($user->id, $planet->id, $assignmentService);

        $role = isset($data['intended_role'])
            ? FleetIntendedRole::tryFrom($data['intended_role'])
            : null;

        try {
            $fleetService->createFleet($user, $planet, $data['name'], $role);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', __('Fleet created.'));
    }

    public function renameFleet(
        Request $request,
        Planet $planet,
        Fleet $fleet,
        FleetManagementService $fleetService,
        SoloPlanetAssignmentService $assignmentService,
    ): RedirectResponse {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);

        $user = $request->user();
        $this->resolveAssignment($user->id, $planet->id, $assignmentService);

        if ((int) $fleet->planet_id !== (int) $planet->id) {
            abort(404);
        }

        try {
            $fleetService->renameFleet($user, $fleet, $data['name']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', __('Fleet renamed.'));
    }

    public function assignShips(
        Request $request,
        Planet $planet,
        Fleet $fleet,
        FleetManagementService $fleetService,
        SoloPlanetAssignmentService $assignmentService,
    ): RedirectResponse {
        $data = $request->validate([
            'ship_class' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $user = $request->user();
        $this->resolveAssignment($user->id, $planet->id, $assignmentService);

        if ((int) $fleet->planet_id !== (int) $planet->id) {
            abort(404);
        }

        try {
            $fleetService->assignShipsToFleet($user, $fleet, $data['ship_class'], (int) $data['quantity']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', __('Ships assigned to fleet.'));
    }

    public function releaseShips(
        Request $request,
        Planet $planet,
        Fleet $fleet,
        FleetManagementService $fleetService,
        SoloPlanetAssignmentService $assignmentService,
    ): RedirectResponse {
        $data = $request->validate([
            'ship_class' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $user = $request->user();
        $this->resolveAssignment($user->id, $planet->id, $assignmentService);

        if ((int) $fleet->planet_id !== (int) $planet->id) {
            abort(404);
        }

        try {
            $fleetService->releaseShipsFromFleet($user, $fleet, $data['ship_class'], (int) $data['quantity']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', __('Ships returned to hangar.'));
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
