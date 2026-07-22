<?php

namespace App\Http\Controllers;

use App\Models\GameRound;
use App\Services\War\LeaderboardService;
use App\Services\War\PlayerRoundScoreService;
use App\Services\War\SoloPlanetAssignmentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(
        Request $request,
        LeaderboardService $leaderboards,
        SoloPlanetAssignmentService $planets,
        PlayerRoundScoreService $scores,
    ): View {
        $user = $request->user();
        $round = GameRound::active();

        if ($round) {
            $planets->ensureAssigned($user, $round);
            $scores->ensureScore($user, $round);
        }

        return view('leaderboards.index', [
            'round' => $round,
            'players' => $round ? $leaderboards->playerBoard($round, 25) : collect(),
            'alliances' => $round ? $leaderboards->allianceBoard($round, 25) : collect(),
            'planets' => $round ? $leaderboards->planetBoard($round, 25) : collect(),
            'myScore' => $round ? $scores->ensureScore($user, $round) : null,
        ]);
    }
}
