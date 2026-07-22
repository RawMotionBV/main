<?php

namespace App\Http\Controllers;

use App\Models\Faction;
use App\Services\DiplomacyService;
use App\Services\FactionReputationService;
use App\Support\FactionReputation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class DiplomacyController extends Controller
{
    public function index(Request $request, FactionReputationService $reputationService, DiplomacyService $diplomacyService): View
    {
        $user = $request->user();
        $reputationService->ensureInitialized($user);

        $profile = $user->playerProfile;

        $rows = Faction::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (Faction $faction) use ($user, $diplomacyService) {
                $record = $user->playerFactionReputations()
                    ->where('faction_id', $faction->id)
                    ->first();

                $value = $record?->reputation_value ?? 0;
                $stance = FactionReputation::stance($value);

                return [
                    'faction' => $faction,
                    'reputation_value' => $value,
                    'stance' => $stance,
                    'actions' => $diplomacyService->actionsFor($user, $faction, $value),
                ];
            });

        return view('diplomacy.index', [
            'profile' => $profile,
            'factionRows' => $rows,
            'diplomacyCooldownUntil' => $profile?->diplomacy_available_at,
        ]);
    }

    public function act(Request $request, Faction $faction, string $action, DiplomacyService $diplomacyService): RedirectResponse
    {
        try {
            $diplomacyService->execute($request->user(), $faction, $action);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with(
            'status',
            __('Diplomatic action recorded with :faction.', ['faction' => $faction->name]),
        );
    }
}
