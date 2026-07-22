<?php

namespace App\Http\Controllers;

use App\Models\GameRound;
use App\Models\SeasonUnlockNode;
use App\Services\Alliances\PlayerRoundScoreService;
use App\Services\Season\SeasonUnlockService;
use App\Services\War\LeaderboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeasonProgressController extends Controller
{
    public function index(
        Request $request,
        SeasonUnlockService $unlocks,
        PlayerRoundScoreService $scores,
        LeaderboardService $leaderboards,
    ): View {
        $user = $request->user();
        $round = GameRound::active();

        return view('season.progress', [
            'round' => $round,
            'seasonPoints' => $round ? $scores->scoreFor($user, $round) : 0,
            'rank' => $round ? $this->playerRank($leaderboards, $round, $user->id) : null,
            'trees' => $round ? $unlocks->treesForPlayer($user, $round) : collect(),
        ]);
    }

    public function unlock(Request $request, SeasonUnlockNode $seasonUnlockNode, SeasonUnlockService $unlocks): RedirectResponse
    {
        $round = GameRound::active();
        abort_if($round === null, 404);

        $unlocks->unlockNode($request->user(), $round, $seasonUnlockNode);

        return back()->with('status', __('Unlock acquired for this season.'));
    }

    private function playerRank(LeaderboardService $leaderboards, GameRound $round, int $userId): ?int
    {
        $board = $leaderboards->playerBoard($round, 500);
        foreach ($board as $index => $row) {
            if ((int) ($row->user_id ?? 0) === $userId) {
                return $index + 1;
            }
        }

        return null;
    }
}
