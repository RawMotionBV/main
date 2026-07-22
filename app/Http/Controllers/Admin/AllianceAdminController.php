<?php

namespace App\Http\Controllers\Admin;

use App\Models\Alliance;
use App\Models\AllianceRoundActivation;
use App\Models\GameRound;
use App\Models\PlayerRoundScore;
use App\Models\User;
use App\Services\Alliances\AlliancePointsService;
use App\Services\Alliances\AllianceService;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AllianceAdminController extends AdminController
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin(AdminPermission::ALLIANCES_VIEW);

        $roundId = $request->integer('game_round_id') ?: GameRound::active()?->id;

        $query = Alliance::query()->with(['gameRound', 'sector', 'founder:id,name'])->orderByDesc('id');
        if ($roundId) {
            $query->where('game_round_id', $roundId);
        }

        return view('admin.alliances.index', [
            'alliances' => $query->paginate(25)->withQueryString(),
            'rounds' => GameRound::query()->orderByDesc('start_at')->get(['id', 'name', 'season_phase', 'active_season_start_at', 'membership_locked_at']),
            'selectedRoundId' => $roundId,
        ]);
    }

    public function show(Alliance $alliance): View
    {
        $this->authorizeAdmin(AdminPermission::ALLIANCES_VIEW);

        $alliance->load([
            'gameRound',
            'sector',
            'founder',
            'activeMembers.user',
            'roundActivations',
            'supportTroops.fromUser',
            'supportTroops.toUser',
        ]);

        $scores = PlayerRoundScore::query()
            ->where('game_round_id', $alliance->game_round_id)
            ->whereIn('user_id', $alliance->activeMembers->pluck('user_id'))
            ->pluck('score', 'user_id');

        return view('admin.alliances.show', [
            'alliance' => $alliance,
            'memberScores' => $scores,
            'activation' => $alliance->roundActivations->firstWhere('game_round_id', $alliance->game_round_id),
        ]);
    }

    public function markActivationPaid(Request $request, AllianceRoundActivation $activation, AllianceService $alliances): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::ALLIANCES_MANAGE);

        $data = $request->validate([
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:paid,waived'],
        ]);

        $status = ($data['status'] ?? 'paid') === 'waived'
            ? \App\Enums\AllianceActivationStatus::Waived
            : \App\Enums\AllianceActivationStatus::Paid;

        $alliances->markActivationPaid(
            $activation,
            $request->user(),
            $data['payment_reference'] ?? null,
            $status,
        );

        return back()->with('status', __('Alliance activation updated.'));
    }

    public function adjustPoints(
        Request $request,
        User $user,
        AlliancePointsService $points,
    ): RedirectResponse {
        $this->authorizeAdmin(AdminPermission::ALLIANCES_MANAGE);

        $data = $request->validate([
            'game_round_id' => ['required', 'integer', 'exists:game_rounds,id'],
            'points' => ['required', 'integer', 'min:0'],
        ]);

        $round = GameRound::query()->findOrFail($data['game_round_id']);
        $points->adjustScore($user, $round, (int) $data['points'], $request->user());

        return back()->with('status', __('Round points updated for :name.', ['name' => $user->name]));
    }
}
