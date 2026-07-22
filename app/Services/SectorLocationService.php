<?php

namespace App\Services;

use App\Models\EventLog;
use App\Models\PlayerSector;
use App\Models\Sector;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SectorLocationService
{
    /**
     * Ensure the player has a current sector (for legacy accounts created before sectors).
     */
    public function ensureLocated(User $user): void
    {
        $profile = $user->playerProfile;

        if ($profile === null || $profile->current_sector_id !== null) {
            return;
        }

        $startingSector = Sector::query()
            ->where('is_starting_sector', true)
            ->where('is_active', true)
            ->first();

        if ($startingSector === null) {
            return;
        }

        $this->assignSector($user, $startingSector, logTravel: false, logDiscovery: true);
    }

    public function assignSector(User $user, Sector $sector, bool $logTravel = false, bool $logDiscovery = false): void
    {
        DB::transaction(function () use ($user, $sector, $logTravel, $logDiscovery): void {
            $profile = $user->playerProfile()->lockForUpdate()->firstOrFail();

            $wasDiscovered = PlayerSector::query()
                ->where('user_id', $user->id)
                ->where('sector_id', $sector->id)
                ->exists();

            if (! $wasDiscovered) {
                PlayerSector::query()->create([
                    'user_id' => $user->id,
                    'sector_id' => $sector->id,
                    'discovered_at' => now(),
                ]);

                if ($logDiscovery) {
                    EventLog::query()->create([
                        'user_id' => $user->id,
                        'category' => 'sector',
                        'title' => 'Sector charted',
                        'body' => sprintf('%s added to your navigation charts.', $sector->name),
                        'happened_at' => now(),
                    ]);
                }
            }

            $previousSectorId = $profile->current_sector_id;
            $profile->update(['current_sector_id' => $sector->id]);

            if ($logTravel && $previousSectorId !== $sector->id) {
                EventLog::query()->create([
                    'user_id' => $user->id,
                    'category' => 'sector',
                    'title' => 'Fleet relocated',
                    'body' => sprintf('Command transferred to %s.', $sector->name),
                    'happened_at' => now(),
                ]);
            } elseif (! $logTravel && $previousSectorId === null) {
                EventLog::query()->create([
                    'user_id' => $user->id,
                    'category' => 'sector',
                    'title' => 'Home sector assigned',
                    'body' => sprintf('Operations anchored in %s.', $sector->name),
                    'happened_at' => now(),
                ]);
            }
        });
    }
}
