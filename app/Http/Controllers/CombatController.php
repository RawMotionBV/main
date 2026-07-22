<?php

namespace App\Http\Controllers;

use App\Models\Encounter;
use App\Services\CombatService;
use App\Support\CombatPower;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class CombatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $profile = $user->playerProfile()->with('currentSector')->first();

        $lastRun = $user->encounterRuns()
            ->with(['encounter', 'sector'])
            ->orderByDesc('resolved_at')
            ->first();

        return view('combat.index', [
            'profile' => $profile,
            'fleetPower' => CombatPower::fleetPower($user),
            'combatReadyCount' => CombatPower::combatReadyShips($user)->count(),
            'encounters' => Encounter::query()->where('is_active', true)->orderBy('danger_level')->orderBy('title')->get(),
            'lastRun' => $lastRun,
            'combatCooldownUntil' => $profile?->combat_available_at,
            'sectorDanger' => $profile?->currentSector?->danger_level,
        ]);
    }

    public function engage(Request $request, Encounter $encounter, CombatService $combatService): RedirectResponse
    {
        try {
            $run = $combatService->engage($request->user(), $encounter);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with(
            'status',
            __('Encounter resolved: :summary', ['summary' => $run->summary]),
        );
    }
}
