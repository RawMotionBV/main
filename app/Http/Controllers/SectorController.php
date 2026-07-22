<?php

namespace App\Http\Controllers;

use App\Models\Sector;
use App\Services\SectorLocationService;
use App\Services\SectorTravelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class SectorController extends Controller
{
    public function index(Request $request, SectorLocationService $sectorLocationService): View
    {
        $user = $request->user();
        $sectorLocationService->ensureLocated($user);

        $profile = $user->playerProfile()->with('currentSector')->first();
        $discoveredIds = $user->playerSectors()->pluck('sector_id');
        $hasActiveMission = $user->missionRuns()
            ->where('status', \App\Enums\MissionRunStatus::Active)
            ->exists();

        $sectors = Sector::query()
            ->where('is_active', true)
            ->orderBy('min_commander_level')
            ->orderBy('name')
            ->get()
            ->map(function (Sector $sector) use ($profile, $discoveredIds, $hasActiveMission) {
                $discovered = $discoveredIds->contains($sector->id);
                $isCurrent = $profile?->current_sector_id === $sector->id;
                $canTravel = $profile !== null
                    && ! $isCurrent
                    && ! $hasActiveMission
                    && $profile->level >= $sector->min_commander_level
                    && ($profile->travel_available_at === null || $profile->travel_available_at->isPast());

                return [
                    'sector' => $sector,
                    'discovered' => $discovered,
                    'is_current' => $isCurrent,
                    'can_travel' => $canTravel,
                ];
            });

        return view('sectors.index', [
            'profile' => $profile,
            'sectorRows' => $sectors,
            'travelCooldownUntil' => $profile?->travel_available_at,
        ]);
    }

    public function travel(Request $request, Sector $sector, SectorTravelService $sectorTravelService): RedirectResponse
    {
        try {
            $sectorTravelService->travel($request->user(), $sector);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->route('sectors.index')
            ->with('status', __('Fleet relocated to :sector.', ['sector' => $sector->name]));
    }
}
