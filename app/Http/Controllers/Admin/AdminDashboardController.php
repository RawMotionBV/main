<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MissionRunStatus;
use App\Http\Controllers\Controller;
use App\Models\EventLog;
use App\Models\Faction;
use App\Models\MissionRun;
use App\Models\Sector;
use App\Models\Ship;
use App\Models\User;
use App\Services\GameTick\GameTickRunner;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'users' => User::query()->count(),
                'active_missions' => MissionRun::query()->where('status', MissionRunStatus::Active)->count(),
                'ships' => Ship::query()->count(),
                'sectors' => Sector::query()->where('is_active', true)->count(),
                'factions' => Faction::query()->where('is_active', true)->count(),
            ],
            'recentEvents' => EventLog::query()
                ->with('user:id,name,email')
                ->orderByDesc('happened_at')
                ->limit(12)
                ->get(),
            'newestPlayers' => User::query()
                ->with('roles')
                ->orderByDesc('created_at')
                ->limit(8)
                ->get(['id', 'name', 'email', 'created_at', 'is_admin']),
            'gameTick' => [
                'last_run' => GameTickRunner::lastRunSummary(),
                'due_mission_runs' => MissionRun::query()
                    ->where('status', MissionRunStatus::Active)
                    ->whereNotNull('ends_at')
                    ->where('ends_at', '<=', now())
                    ->count(),
            ],
        ]);
    }
}
