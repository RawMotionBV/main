<?php

namespace App\Http\Controllers\Admin;

use App\Models\GameRound;
use App\Models\GameRoundArchive;
use App\Models\SeasonRewardGrant;
use App\Services\GameRounds\RoundEndSnapshotBuilder;
use App\Services\GameRounds\RoundRolloverService;
use App\Services\GameRounds\SeasonRewardAssignmentService;
use App\Services\GameRounds\SeasonRewardEligibilityService;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameRoundRolloverController extends AdminController
{
    public function operations(RoundRolloverService $service): View
    {
        $this->authorizeAdmin(AdminPermission::ROUNDS_MANAGE);

        $active = GameRound::active();

        return view('admin.game-rounds.operations', [
            'active' => $active,
            'recentArchives' => GameRoundArchive::query()
                ->with(['gameRound', 'triggeredBy:id,name'])
                ->orderByDesc('archived_at')
                ->limit(10)
                ->get(),
            'history' => GameRound::query()->with('archive')->orderByDesc('start_at')->limit(15)->get(),
        ]);
    }

    public function preview(GameRound $gameRound, RoundRolloverService $service): View
    {
        $this->authorizeAdmin(AdminPermission::ROUNDS_MANAGE);

        return view('admin.game-rounds.rollover', [
            'preview' => $service->preview($gameRound),
            'round' => $gameRound,
        ]);
    }

    public function execute(Request $request, GameRound $gameRound, RoundRolloverService $service): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::ROUNDS_MANAGE);

        $data = $request->validate([
            'confirm_phrase' => ['required', 'string'],
            'next_round_name' => ['nullable', 'string', 'max:255'],
            'create_next_round' => ['nullable', 'boolean'],
            'reset_players' => ['nullable', 'boolean'],
        ]);

        try {
            $result = $service->execute($gameRound, $request->user(), [
                'confirm_phrase' => $data['confirm_phrase'],
                'next_round_name' => $data['next_round_name'] ?? null,
                'create_next_round' => $request->boolean('create_next_round', true),
                'reset_players' => $request->boolean('reset_players', true),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()
            ->route('admin.game-rounds.operations')
            ->with('rollover_result', $result);
    }

    public function reports(): View
    {
        $this->authorizeAdmin(AdminPermission::ROUNDS_MANAGE);

        return view('admin.season-reports.index', [
            'archives' => GameRoundArchive::query()
                ->with('gameRound')
                ->orderByDesc('archived_at')
                ->paginate(20),
        ]);
    }

    public function candidate(GameRound $gameRound, RoundEndSnapshotBuilder $builder): View
    {
        $this->authorizeAdmin(AdminPermission::ROUNDS_MANAGE);

        abort_if($gameRound->archive()->exists(), 404);

        return view('admin.game-rounds.report', [
            'round' => $gameRound,
            'archive' => null,
            'summary' => $builder->build($gameRound),
            'is_candidate' => true,
            'rewardPreview' => [],
            'grants' => collect(),
        ]);
    }

    public function archive(GameRound $gameRound, SeasonRewardEligibilityService $eligibility): View
    {
        $this->authorizeAdmin(AdminPermission::ROUNDS_MANAGE);

        $archive = $gameRound->archive;

        abort_if($archive === null, 404);

        return view('admin.game-rounds.report', [
            'round' => $gameRound,
            'archive' => $archive,
            'summary' => $archive->summary ?? [],
            'is_candidate' => false,
            'rewardPreview' => $eligibility->previewWithStatus($archive->game_round_id, $archive->summary ?? []),
            'grants' => SeasonRewardGrant::query()
                ->where('game_round_id', $gameRound->id)
                ->with('user:id,name')
                ->orderByDesc('granted_at')
                ->get(),
        ]);
    }

    public function assignRewards(Request $request, GameRound $gameRound, SeasonRewardAssignmentService $assignment): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::ROUNDS_MANAGE);

        $archive = $gameRound->archive;
        abort_if($archive === null, 404);

        $data = $request->validate([
            'confirm_phrase' => ['required', 'string'],
        ]);

        try {
            $result = $assignment->assign($archive, $request->user(), $data['confirm_phrase']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('reward_result', $result);
    }
}
