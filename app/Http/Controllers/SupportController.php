<?php

namespace App\Http\Controllers;

use App\Enums\FleetSupportMissionType;
use App\Models\Fleet;
use App\Models\FleetStrike;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\User;
use App\Models\RoundPlanetAssignment;
use App\Services\Combat\FleetSupportPageService;
use App\Services\Combat\FleetSupportSchedulingService;
use App\Services\War\SoloPlanetAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function redirectPrimary(Request $request, SoloPlanetAssignmentService $assignments): RedirectResponse|View
    {
        $assignment = $assignments->ensureAssigned($request->user());
        if ($assignment === null) {
            return view('fleet-support.unavailable');
        }

        return redirect()->route('planets.fleet-support', $assignment->planet_id);
    }

    public function index(
        Request $request,
        Planet $planet,
        SoloPlanetAssignmentService $assignmentService,
        FleetSupportPageService $page,
        FleetSupportSchedulingService $scheduler,
    ): View {
        $user = $request->user();
        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);
        $round = GameRound::query()->findOrFail($assignment->game_round_id);
        $view = $page->present($user, $round, (int) $planet->id);

        $preview = null;
        $previewError = null;
        $mode = (string) $request->input('mode', 'reinforcement');

        if ($request->filled(['fleet_id', 'target_key']) && $mode === 'reinforcement') {
            try {
                [$allyId, $planetId] = $this->parseTargetKey((string) $request->input('target_key'));
                $fleet = $this->loadFleet($user, $planet, (int) $request->input('fleet_id'));
                $ally = User::query()->findOrFail($allyId);
                $targetPlanet = Planet::query()->findOrFail($planetId);
                $preview = $scheduler->previewReinforcement($user, $fleet, $ally, $targetPlanet, $round);
            } catch (\Illuminate\Validation\ValidationException $e) {
                $previewError = collect($e->errors())->flatten()->first();
            }
        }

        if ($request->filled(['fleet_id', 'fleet_strike_id']) && $mode === 'interception') {
            try {
                $fleet = $this->loadFleet($user, $planet, (int) $request->input('fleet_id'));
                $strike = FleetStrike::query()->findOrFail((int) $request->input('fleet_strike_id'));
                $preview = $scheduler->previewInterception($user, $fleet, $strike, $round);
            } catch (\Illuminate\Validation\ValidationException $e) {
                $previewError = collect($e->errors())->flatten()->first();
            }
        }

        return view('fleet-support.index', [
            'planet' => $planet,
            'supportView' => $view,
            'mode' => $mode,
            'preview' => $preview,
            'previewError' => $previewError,
            'selectedFleetId' => (int) $request->input('fleet_id', 0),
            'selectedTargetKey' => (string) $request->input('target_key', ''),
            'selectedStrikeId' => (int) $request->input('fleet_strike_id', 0),
        ]);
    }

    public function storeReinforcement(
        Request $request,
        Planet $planet,
        SoloPlanetAssignmentService $assignmentService,
        FleetSupportSchedulingService $scheduler,
    ): RedirectResponse {
        $data = $request->validate([
            'fleet_id' => ['required', 'integer'],
            'target_key' => ['required', 'regex:/^\d+:\d+$/'],
            'confirm_launch' => ['accepted'],
        ]);

        $user = $request->user();
        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);
        $round = GameRound::query()->findOrFail($assignment->game_round_id);
        [$allyId, $targetPlanetId] = $this->parseTargetKey($data['target_key']);
        $fleet = $this->loadFleet($user, $planet, (int) $data['fleet_id']);
        $ally = User::query()->findOrFail($allyId);
        $targetPlanet = Planet::query()->findOrFail($targetPlanetId);

        try {
            $scheduler->confirmReinforcement($user, $fleet, $ally, $targetPlanet, $round);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('planets.fleet-support', $planet)->with('status', __('Reinforcement mission launched.'));
    }

    public function storeInterception(
        Request $request,
        Planet $planet,
        SoloPlanetAssignmentService $assignmentService,
        FleetSupportSchedulingService $scheduler,
    ): RedirectResponse {
        $data = $request->validate([
            'fleet_id' => ['required', 'integer'],
            'fleet_strike_id' => ['required', 'integer'],
            'confirm_launch' => ['accepted'],
        ]);

        $user = $request->user();
        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);
        $round = GameRound::query()->findOrFail($assignment->game_round_id);
        $fleet = $this->loadFleet($user, $planet, (int) $data['fleet_id']);
        $strike = FleetStrike::query()->findOrFail((int) $data['fleet_strike_id']);

        try {
            $scheduler->confirmInterception($user, $fleet, $strike, $round);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('planets.fleet-support', $planet)->with('status', __('Interception mission launched.'));
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parseTargetKey(string $key): array
    {
        if (! preg_match('/^(\d+):(\d+)$/', $key, $m)) {
            abort(422);
        }

        return [(int) $m[1], (int) $m[2]];
    }

    private function loadFleet(User $user, Planet $planet, int $fleetId): Fleet
    {
        return Fleet::query()
            ->where('user_id', $user->id)
            ->where('planet_id', $planet->id)
            ->findOrFail($fleetId);
    }

    private function resolveAssignment(int $userId, int $planetId, SoloPlanetAssignmentService $assignmentService): RoundPlanetAssignment
    {
        $assignment = RoundPlanetAssignment::query()
            ->where('user_id', $userId)
            ->where('planet_id', $planetId)
            ->first();

        if ($assignment === null) {
            $user = User::query()->findOrFail($userId);
            $assignment = $assignmentService->ensureAssigned($user);
        }

        if ($assignment === null || (int) $assignment->planet_id !== $planetId) {
            abort(403);
        }

        return $assignment;
    }
}
