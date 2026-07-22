<?php

namespace App\Http\Controllers;

use App\Models\Fleet;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use App\Services\Combat\AttackPageService;
use App\Services\Combat\FleetStrikeSchedulingService;
use App\Services\War\SoloPlanetAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttackController extends Controller
{
    public function redirectPrimary(Request $request, SoloPlanetAssignmentService $assignments): RedirectResponse|View
    {
        $assignment = $assignments->ensureAssigned($request->user());

        if ($assignment === null) {
            return view('attack.unavailable');
        }

        return redirect()->route('planets.attack', $assignment->planet_id);
    }

    public function index(
        Request $request,
        Planet $planet,
        SoloPlanetAssignmentService $assignmentService,
        AttackPageService $attackPage,
        FleetStrikeSchedulingService $scheduler,
    ): View {
        $user = $request->user();
        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);
        $round = GameRound::query()->findOrFail($assignment->game_round_id);

        $view = $attackPage->present($user, $round, (int) $planet->id);

        $preview = null;
        $previewError = null;
        if ($request->filled(['fleet_id', 'target_key'])) {
            [$targetUserId, $targetPlanetId] = $this->parseTargetKey((string) $request->input('target_key'));
            try {
                $fleet = Fleet::query()
                    ->where('user_id', $user->id)
                    ->where('planet_id', $planet->id)
                    ->findOrFail((int) $request->input('fleet_id'));
                $defender = User::query()->findOrFail($targetUserId);
                $targetPlanet = Planet::query()->findOrFail($targetPlanetId);

                $preview = $scheduler->preview($user, $fleet, $defender, $targetPlanet, $round);
            } catch (\Illuminate\Validation\ValidationException $e) {
                $previewError = collect($e->errors())->flatten()->first();
            }
        }

        $selectedTargetKey = $request->filled('target_key')
            ? (string) $request->input('target_key')
            : '';

        return view('attack.index', [
            'planet' => $planet,
            'attackView' => $view,
            'preview' => $preview,
            'previewError' => $previewError,
            'selectedFleetId' => (int) $request->input('fleet_id', 0),
            'selectedTargetKey' => $selectedTargetKey,
        ]);
    }

    public function store(
        Request $request,
        Planet $planet,
        SoloPlanetAssignmentService $assignmentService,
        FleetStrikeSchedulingService $scheduler,
    ): RedirectResponse {
        $data = $request->validate([
            'fleet_id' => ['required', 'integer'],
            'target_key' => ['required', 'string', 'regex:/^\d+:\d+$/'],
            'confirm_launch' => ['accepted'],
        ]);

        [$targetUserId, $targetPlanetId] = $this->parseTargetKey($data['target_key']);

        $user = $request->user();
        $assignment = $this->resolveAssignment($user->id, $planet->id, $assignmentService);
        $round = GameRound::query()->findOrFail($assignment->game_round_id);

        $fleet = Fleet::query()
            ->where('user_id', $user->id)
            ->where('planet_id', $planet->id)
            ->findOrFail((int) $data['fleet_id']);
        $defender = User::query()->findOrFail($targetUserId);
        $targetPlanet = Planet::query()->findOrFail($targetPlanetId);

        try {
            $strike = $scheduler->confirmAndSchedule($user, $fleet, $defender, $targetPlanet, $round);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()
                ->withInput()
                ->withErrors($e->errors());
        }

        return redirect()
            ->route('planets.attack', $planet)
            ->with('status', __('Strike launched. Fleet in transit — arrival :time UTC.', [
                'time' => $strike->arrives_at?->format('M j, H:i') ?? '?',
            ]));
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parseTargetKey(string $key): array
    {
        if (! preg_match('/^(\d+):(\d+)$/', $key, $m)) {
            abort(422, __('Invalid target selection.'));
        }

        return [(int) $m[1], (int) $m[2]];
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
            $user = User::query()->findOrFail($userId);
            $assignment = $assignmentService->ensureAssigned($user);
        }

        if ($assignment === null || (int) $assignment->planet_id !== $planetId) {
            abort(403, __('You are not assigned to this planet.'));
        }

        return $assignment;
    }
}
