<?php

namespace App\Services\Alliances;

use App\Enums\GameRoundSeasonPhase;
use App\Models\GameRound;
use Illuminate\Support\Facades\DB;

/**
 * Advances season_phase on active rounds (1 week pre-season → active month).
 */
final class GameRoundSeasonPhaseService
{
    public function syncRound(GameRound $round): GameRound
    {
        if (! $round->is_active) {
            return $round;
        }

        $round->syncActiveSeasonStart();

        $activeStart = $round->active_season_start_at;
        if (! $activeStart) {
            return $round;
        }

        if (now()->lt($activeStart)) {
            if ($round->seasonPhase() !== GameRoundSeasonPhase::PreSeason) {
                $round->update(['season_phase' => GameRoundSeasonPhase::PreSeason->value]);
            }

            return $round->fresh();
        }

        return DB::transaction(function () use ($round, $activeStart): GameRound {
            /** @var GameRound $locked */
            $locked = GameRound::query()->lockForUpdate()->findOrFail($round->id);

            $updates = ['season_phase' => GameRoundSeasonPhase::Active->value];
            if ($locked->membership_locked_at === null) {
                $updates['membership_locked_at'] = $activeStart;
                AllianceAudit::log(
                    null,
                    $locked,
                    null,
                    'season.membership_locked',
                    __('Alliance rosters locked at active season start.'),
                    ['locked_at' => $activeStart->toIso8601String()],
                );
            }

            $locked->update($updates);

            return $locked->fresh();
        });
    }

    public function syncActiveRounds(): int
    {
        $count = 0;
        GameRound::query()
            ->where('is_active', true)
            ->each(function (GameRound $round) use (&$count): void {
                $before = $round->season_phase;
                $after = $this->syncRound($round);
                if ($before !== $after->season_phase) {
                    $count++;
                }
            });

        return $count;
    }
}
