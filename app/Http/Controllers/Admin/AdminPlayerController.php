<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sector;
use App\Models\User;
use App\Support\FactionReputation;
use Illuminate\View\View;

class AdminPlayerController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->with('roles')
            ->withCount(['ships', 'missionRuns'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.players.index', [
            'users' => $users,
        ]);
    }

    public function show(User $user): View
    {
        $user->load([
            'roles',
            'playerProfile.currentSector',
            'playerResource',
            'ships',
            'missionRuns' => fn ($q) => $q->with('mission')->orderByDesc('updated_at')->limit(15),
            'playerFactionReputations.faction',
            'eventLogs' => fn ($q) => $q->orderByDesc('happened_at')->limit(15),
        ]);

        $reputationRows = $user->playerFactionReputations->map(function ($record) {
            return [
                'faction' => $record->faction,
                'value' => $record->reputation_value,
                'stance' => FactionReputation::stance($record->reputation_value),
            ];
        });

        return view('admin.players.show', [
            'player' => $user,
            'reputationRows' => $reputationRows,
            'sectors' => Sector::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
