<?php

namespace App\Http\Controllers;

use App\Models\Battle;
use App\Models\GameRound;
use App\Models\User;
use App\Services\Combat\CombatNotificationService;
use App\Services\War\BattleService;
use App\Services\War\PlayerRoundScoreService;
use App\Services\War\SoloPlanetAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    public function index(Request $request, SoloPlanetAssignmentService $planets, PlayerRoundScoreService $scores): View
    {
        $user = $request->user();
        $round = GameRound::active();
        $assignment = $round ? $planets->ensureAssigned($user, $round) : null;
        $myScore = $round ? $scores->ensureScore($user, $round) : null;

        $pendingBattles = $round
            ? Battle::query()
                ->where('game_round_id', $round->id)
                ->where('status', 'pending')
                ->with(['participants.user', 'primaryDefender'])
                ->latest()
                ->limit(20)
                ->get()
            : collect();

        $recentBattles = $round
            ? Battle::query()
                ->where('game_round_id', $round->id)
                ->where('status', 'resolved')
                ->with(['participants.user', 'primaryDefender'])
                ->latest('resolved_at')
                ->limit(10)
                ->get()
            : collect();

        return view('war.index', [
            'round' => $round,
            'assignment' => $assignment,
            'myScore' => $myScore,
            'pendingBattles' => $pendingBattles,
            'recentBattles' => $recentBattles,
        ]);
    }

    public function show(Request $request, Battle $battle, CombatNotificationService $combatNotifications): View
    {
        $this->authorize('view', $battle);
        $combatNotifications->markBattleReportsReadForUser($request->user(), $battle->id);

        $battle->load(['participants.user', 'primaryDefender', 'createdBy', 'battleLog']);

        return view('war.show', ['battle' => $battle]);
    }

    public function store(Request $request, BattleService $battles): RedirectResponse
    {
        $round = GameRound::active();
        if (! $round) {
            return back()->withErrors(['battle' => __('No active round for war.')]);
        }

        $data = $request->validate([
            'defender_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $defender = User::query()->findOrFail($data['defender_user_id']);
        $battle = $battles->createAttack($request->user(), $defender, $round);

        return redirect()->route('war.show', $battle)->with('status', __('Battle staged. Co-attackers may join before launch.'));
    }

    public function joinAttack(Request $request, Battle $battle, BattleService $battles): RedirectResponse
    {
        $battles->joinAttack($battle, $request->user());

        return back()->with('status', __('Joined attack wing.'));
    }

    public function joinDefense(Request $request, Battle $battle, BattleService $battles): RedirectResponse
    {
        $battles->joinDefense($battle, $request->user());

        return back()->with('status', __('Providing defensive support.'));
    }

    public function launch(Request $request, Battle $battle, BattleService $battles): RedirectResponse
    {
        $battle = $battles->launch($battle, $request->user());

        return redirect()->route('war.show', $battle)->with('status', __('Battle resolved.'));
    }
}
