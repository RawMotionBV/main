<?php

namespace App\Services;

use App\Models\PlayerProfile;
use App\Models\Sector;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SectorTravelService
{
    public function __construct(
        private SectorLocationService $sectorLocationService,
    ) {}

    /**
     * @throws ValidationException
     */
    public function travel(User $user, Sector $sector): void
    {
        if (! $sector->is_active) {
            throw ValidationException::withMessages([
                'sector' => __('This sector is not open to travel.'),
            ]);
        }

        $profile = $user->playerProfile()->firstOrFail();

        if ($profile->current_sector_id === $sector->id) {
            throw ValidationException::withMessages([
                'sector' => __('Your fleet is already in this sector.'),
            ]);
        }

        if ($profile->level < $sector->min_commander_level) {
            throw ValidationException::withMessages([
                'sector' => __('Requires commander level :level to enter this sector.', [
                    'level' => $sector->min_commander_level,
                ]),
            ]);
        }

        if ($profile->travel_available_at !== null && $profile->travel_available_at->isFuture()) {
            throw ValidationException::withMessages([
                'sector' => __('Jump drives recharging until :time UTC.', [
                    'time' => $profile->travel_available_at->format('H:i'),
                ]),
            ]);
        }

        $activeMission = $user->missionRuns()
            ->where('status', \App\Enums\MissionRunStatus::Active)
            ->exists();

        if ($activeMission) {
            throw ValidationException::withMessages([
                'sector' => __('Resolve your active mission before relocating the fleet.'),
            ]);
        }

        DB::transaction(function () use ($user, $profile, $sector): void {
            /** @var PlayerProfile $locked */
            $locked = PlayerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            if ($locked->travel_available_at !== null && $locked->travel_available_at->isFuture()) {
                throw ValidationException::withMessages([
                    'sector' => __('Jump drives recharging until :time UTC.', [
                        'time' => $locked->travel_available_at->format('H:i'),
                    ]),
                ]);
            }

            $cooldownMinutes = (int) config('galactic.sectors.travel_cooldown_minutes', 5);
            $locked->update([
                'travel_available_at' => now()->addMinutes($cooldownMinutes),
            ]);
        });

        $this->sectorLocationService->assignSector($user, $sector, logTravel: true, logDiscovery: true);
    }
}
