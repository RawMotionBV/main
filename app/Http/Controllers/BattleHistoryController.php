<?php

namespace App\Http\Controllers;

use App\Enums\BattleStatus;
use App\Models\Battle;
use App\Services\Combat\CombatNotificationService;
use App\Services\War\BattleReportBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BattleHistoryController extends Controller
{
    use AuthorizesRequests;
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Battle::class);

        $filter = $request->string('role')->toString();
        $userId = $request->user()->id;

        $query = Battle::query()
            ->where('status', BattleStatus::Resolved)
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userId))
            ->with(['battleLog', 'participants' => fn ($q) => $q->where('user_id', $userId)])
            ->orderByDesc('resolved_at');

        if ($filter === 'attacks') {
            $query->whereHas('participants', function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->whereIn('role', ['primary_attacker', 'co_attacker']);
            });
        } elseif ($filter === 'defenses') {
            $query->whereHas('participants', function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->where('role', 'primary_defender');
            });
        } elseif ($filter === 'supports') {
            $query->whereHas('participants', function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->where('role', 'support_defender');
            });
        }

        $battles = $query->paginate(15)->withQueryString();

        return view('battles.index', [
            'battles' => $battles,
            'filter' => $filter,
        ]);
    }

    public function show(Request $request, Battle $battle, BattleReportBuilder $reportBuilder, CombatNotificationService $combatNotifications): View
    {
        $this->authorize('view', $battle);
        $combatNotifications->markBattleReportsReadForUser($request->user(), $battle->id);

        $battle->load([
            'battleLog.participants.user',
            'battleLog.factors',
            'battleLog.events',
            'gameRound',
            'participants.user',
        ]);

        $log = $battle->battleLog;
        abort_unless($log !== null, 404);

        return view('battles.show', [
            'battle' => $battle,
            'log' => $log,
            'summaryLines' => $reportBuilder->summaryLines($log),
            'scoreEvents' => $reportBuilder->scoreEventsForBattle($log),
            'defenseDetail' => $reportBuilder->defenseDetail($log),
        ]);
    }
}
