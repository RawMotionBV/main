<?php

namespace App\Services;

use App\Models\EventLog;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Support\GameBalance;
use Illuminate\Support\Facades\DB;

class PlayerProgressionService
{
    public function awardMissionExperience(User $user, bool $success): void
    {
        $profile = $user->playerProfile()->firstOrFail();

        $gain = $success
            ? (int) config('galactic.progression.experience_per_mission_success', 45)
            : (int) config('galactic.progression.experience_per_mission_failure', 12);

        $this->addExperience($profile, $gain);
    }

    public function awardMiningExperience(User $user): void
    {
        $profile = $user->playerProfile;

        if ($profile === null) {
            return;
        }

        $gain = (int) config('galactic.mining.experience_per_action', 8);
        $this->addExperience($profile, $gain);
    }

    public function recordSuccessfulMissionDay(PlayerProfile $profile): bool
    {
        $profile->increment('successful_missions_since_day');
        $profile->refresh();

        $needed = (int) config('galactic.progression.successful_missions_per_day', 2);

        if ($profile->successful_missions_since_day < $needed) {
            return false;
        }

        $newDay = $profile->current_day + 1;

        $profile->update([
            'current_day' => $newDay,
            'successful_missions_since_day' => 0,
        ]);

        EventLog::query()->create([
            'user_id' => $profile->user_id,
            'category' => 'progression',
            'title' => 'Command cycle advanced',
            'body' => sprintf('Day %d begins. Fleet logistics reset for the new cycle.', $newDay),
            'happened_at' => now(),
        ]);

        return true;
    }

    private function addExperience(PlayerProfile $profile, int $gain): PlayerProfile
    {
        return DB::transaction(function () use ($profile, $gain): PlayerProfile {
            /** @var PlayerProfile $locked */
            $locked = PlayerProfile::query()
                ->whereKey($profile->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousLevel = GameBalance::levelFromExperience($locked->experience);
            $locked->increment('experience', $gain);
            $locked->refresh();

            $newLevel = GameBalance::levelFromExperience($locked->experience);
            $locked->update(['level' => $newLevel]);

            if ($newLevel > $previousLevel) {
                EventLog::query()->create([
                    'user_id' => $locked->user_id,
                    'category' => 'progression',
                    'title' => 'Commander promoted',
                    'body' => sprintf(
                        'Reached level %d. Mission credit payouts increase by %d%% per level.',
                        $newLevel,
                        (int) config('galactic.progression.credit_bonus_percent_per_level', 2),
                    ),
                    'happened_at' => now(),
                ]);
            }

            return $locked;
        });
    }
}
