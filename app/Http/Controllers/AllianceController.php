<?php

namespace App\Http\Controllers;

use App\Models\Alliance;
use App\Models\GameRound;
use App\Models\Sector;
use App\Enums\AllianceRole;
use App\Services\Alliances\AllianceActivationService;
use App\Services\Alliances\AllianceLeaderboardService;
use App\Services\Alliances\AllianceService;
use App\Services\Alliances\AllianceSupportService;
use App\Services\Alliances\AllianceSupportTroopService;
use App\Services\Alliances\GameRoundSeasonPhaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AllianceController extends Controller
{
    public function index(
        Request $request,
        AllianceService $alliances,
        AllianceLeaderboardService $leaderboards,
        GameRoundSeasonPhaseService $seasonPhase,
    ): View {
        $round = GameRound::active();
        if ($round) {
            $seasonPhase->syncRound($round);
            $round = $round->fresh();
        }

        $profile = $request->user()->playerProfile;
        $sectorId = $profile?->current_sector_id;

        $sectorAlliances = collect();
        if ($round && $sectorId) {
            $sectorAlliances = Alliance::query()
                ->where('game_round_id', $round->id)
                ->where('sector_id', $sectorId)
                ->with(['founder:id,name', 'sector:id,name'])
                ->orderBy('name')
                ->get();
        }

        return view('alliances.index', [
            'round' => $round,
            'registrationRound' => GameRound::registrationRound(),
            'competitionRound' => GameRound::competitionRound(),
            'currentSector' => $sectorId ? Sector::query()->find($sectorId) : null,
            'membership' => $round ? $alliances->activeMembership($request->user(), $round) : null,
            'alliances' => $sectorAlliances,
            'allianceLeaderboard' => $round ? $leaderboards->forRound($round, $sectorId) : collect(),
            'playerLeaderboard' => $round ? $leaderboards->playerBoard($round, $sectorId) : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $round = GameRound::active();
        $profile = $request->user()->playerProfile;

        return view('alliances.create', [
            'round' => $round,
            'sector' => $profile?->current_sector_id ? Sector::query()->find($profile->current_sector_id) : null,
        ]);
    }

    public function store(Request $request, AllianceService $alliances): RedirectResponse
    {
        $round = GameRound::active();
        if (! $round) {
            return back()->withErrors(['round' => __('No active game round.')]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tag' => ['required', 'string', 'max:6'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $profile = $request->user()->playerProfile;
        $sector = $profile?->current_sector_id ? Sector::query()->find($profile->current_sector_id) : null;
        if (! $sector) {
            return back()->withErrors(['sector' => __('Set your sector before founding an alliance.')]);
        }

        try {
            $alliance = $alliances->createForRound(
                $request->user(),
                $round,
                $sector,
                $data['name'],
                $data['tag'],
                $data['description'] ?? null,
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        return redirect()
            ->route('alliances.show', $alliance)
            ->with('status', __('Alliance created. Complete the 9.99 EUR round activation to open recruitment.'));
    }

    public function show(Request $request, Alliance $alliance, AllianceService $alliances, AllianceLeaderboardService $leaderboards): View
    {
        $alliance->load(['sector', 'founder', 'activeMembers.user', 'roundActivations']);

        $round = $alliance->gameRound;
        $activation = $alliance->roundActivations->firstWhere('game_round_id', $alliance->game_round_id);

        return view('alliances.show', [
            'alliance' => $alliance,
            'round' => $round,
            'activation' => $activation,
            'membership' => $round ? $alliances->activeMembership($request->user(), $round) : null,
            'alliancePoints' => $leaderboards->pointsForAlliance($alliance),
            'supportTroops' => $alliance->supportTroops()->with(['fromUser:id,name', 'toUser:id,name'])->latest()->limit(15)->get(),
        ]);
    }

    public function join(Request $request, Alliance $alliance, AllianceService $alliances): RedirectResponse
    {
        try {
            $alliances->join($request->user(), $alliance);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('You joined :name.', ['name' => $alliance->name]));
    }

    public function leave(Request $request, Alliance $alliance, AllianceService $alliances): RedirectResponse
    {
        try {
            $alliances->leave($request->user(), $alliance);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()->route('alliances.index')->with('status', __('You left the alliance.'));
    }

    public function requestActivation(Request $request, Alliance $alliance, AllianceService $alliances): RedirectResponse
    {
        try {
            $alliances->requestActivationPayment($request->user(), $alliance);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Activation payment pending (9.99 EUR). An operator will confirm once paid.'));
    }

    public function sendSupport(Request $request, Alliance $alliance, AllianceSupportService $support): RedirectResponse
    {
        $data = $request->validate([
            'to_user_id' => ['required', 'integer', 'exists:users,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $to = \App\Models\User::query()->findOrFail($data['to_user_id']);

        try {
            $support->send($request->user(), $to, $alliance, (int) $data['quantity'], $data['notes'] ?? null);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Support troops pledged.'));
    }

    public function leaderboards(Request $request, AllianceLeaderboardService $leaderboards, GameRoundSeasonPhaseService $seasonPhase): View
    {
        $round = GameRound::active();
        if ($round) {
            $seasonPhase->syncRound($round);
            $round = $round->fresh();
        }

        $sectorId = $request->user()->playerProfile?->current_sector_id;

        return view('alliances.leaderboards', [
            'round' => $round,
            'sector' => $sectorId ? Sector::query()->find($sectorId) : null,
            'allianceLeaderboard' => $round ? $leaderboards->forRound($round, $sectorId) : collect(),
            'playerLeaderboard' => $round ? $leaderboards->playerBoard($round, $sectorId) : collect(),
        ]);
    }

    public function activate(Request $request, Alliance $alliance, AllianceActivationService $activation): RedirectResponse
    {
        try {
            $activation->pay($request->user(), $alliance);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Alliance activated for this round.'));
    }

    public function update(Request $request, Alliance $alliance): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'motto' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $alliance->update($data);

        return back()->with('status', __('Alliance profile updated.'));
    }

    public function updateRole(Request $request, Alliance $alliance, AllianceService $alliances): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['required', Rule::in(AllianceRole::values())],
        ]);

        $target = \App\Models\User::query()->findOrFail($data['user_id']);
        try {
            $alliances->changeMemberRole(
                $request->user(),
                $alliance,
                $target,
                AllianceRole::from($data['role']),
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Member role updated.'));
    }

    public function kick(Request $request, Alliance $alliance, AllianceService $alliances): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $target = \App\Models\User::query()->findOrFail($data['user_id']);
        try {
            $alliances->kickMember($request->user(), $alliance, $target);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Member removed.'));
    }

    public function pledgeSupport(Request $request, Alliance $alliance, AllianceSupportTroopService $support): RedirectResponse
    {
        $data = $request->validate([
            'troop_count' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $support->pledge($request->user(), $alliance, (int) $data['troop_count'], null, $data['note'] ?? null);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', __('Support troops pledged.'));
    }
}
