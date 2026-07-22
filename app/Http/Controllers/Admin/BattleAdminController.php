<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BattleStatus;
use App\Models\Battle;
use App\Services\War\BattleReportBuilder;
use App\Support\AdminPermission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BattleAdminController extends AdminController
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin(AdminPermission::BATTLES_VIEW);

        $battles = Battle::query()
            ->where('status', BattleStatus::Resolved)
            ->with(['battleLog', 'gameRound', 'participants.user'])
            ->when($request->filled('round'), function ($q) use ($request) {
                $q->where('game_round_id', $request->integer('round'));
            })
            ->orderByDesc('resolved_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.battles.index', [
            'battles' => $battles,
        ]);
    }

    public function show(Battle $battle, BattleReportBuilder $reportBuilder): View
    {
        $this->authorizeAdmin(AdminPermission::BATTLES_VIEW);

        $battle->load([
            'battleLog.participants.user',
            'battleLog.factors',
            'battleLog.events',
            'gameRound',
            'participants.user',
        ]);

        $log = $battle->battleLog;
        abort_unless($log !== null, 404);

        return view('admin.battles.show', [
            'battle' => $battle,
            'log' => $log,
            'summaryLines' => $reportBuilder->summaryLines($log),
            'scoreEvents' => $reportBuilder->scoreEventsForBattle($log),
        ]);
    }
}
