<?php

namespace App\Services\Alliances;

use App\Models\GameRound;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\PlayerRoundScore;
use App\Models\PlayerRoundScoreEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Round points live in player_round_scores.score (UI label: points).
 * Base snapshot on join: level×100 + floor(credits/1000).
 */
final class AlliancePointsService
{
    public function computeProgressionPoints(User $user): int
    {
        $profile = PlayerProfile::query()->where('user_id', $user->id)->first();
        $resources = PlayerResource::query()->where('user_id', $user->id)->first();

        $level = $profile?->level ?? 1;
        $credits = $resources?->credits ?? 0;

        $perLevel = (int) config('galactic.alliances.scoring.points_per_level', 100);
        $divisor = max(1, (int) config('galactic.alliances.scoring.credits_divisor', 1000));

        return ($level * $perLevel) + (int) floor($credits / $divisor);
    }

    public function ensureJoinSnapshot(User $user, GameRound $round): PlayerRoundScore
    {
        $existing = PlayerRoundScore::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->first();

        if ($existing && $existing->score > 0) {
            return $existing;
        }

        $base = $this->computeProgressionPoints($user);

        return $this->setScore($user, $round, max($existing?->score ?? 0, $base), 'join_snapshot');
    }

    public function scoreFor(User $user, GameRound $round): int
    {
        return (int) PlayerRoundScore::query()
            ->where('game_round_id', $round->id)
            ->where('user_id', $user->id)
            ->value('score');
    }

    public function adjustScore(User $user, GameRound $round, int $points, ?User $admin = null): PlayerRoundScore
    {
        return $this->setScore($user, $round, max(0, $points), 'admin_adjust', [
            'admin_user_id' => $admin?->id,
        ]);
    }

    public function addMissionSuccessPoints(User $user, GameRound $round): PlayerRoundScore
    {
        $delta = (int) config('galactic.alliances.scoring.mission_success_points', 10);

        return $this->addDelta($user, $round, $delta, 'mission_success');
    }

    private function addDelta(User $user, GameRound $round, int $delta, string $reason, ?array $meta = null): PlayerRoundScore
    {
        if ($delta === 0) {
            return PlayerRoundScore::query()->firstOrCreate(
                ['user_id' => $user->id, 'game_round_id' => $round->id],
                ['score' => 0],
            );
        }

        return DB::transaction(function () use ($user, $round, $delta, $reason, $meta): PlayerRoundScore {
            $score = PlayerRoundScore::query()->firstOrCreate(
                ['user_id' => $user->id, 'game_round_id' => $round->id],
                ['score' => 0],
            );

            /** @var PlayerRoundScore $locked */
            $locked = PlayerRoundScore::query()->whereKey($score->id)->lockForUpdate()->firstOrFail();
            $locked->increment('score', $delta);

            if (Schema::hasTable('player_round_score_events')) {
                PlayerRoundScoreEvent::query()->create([
                    'player_round_score_id' => $locked->id,
                    'delta' => $delta,
                    'reason' => $reason,
                    'meta' => $meta,
                    'created_at' => now(),
                ]);
            }

            return $locked->fresh();
        });
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    private function setScore(User $user, GameRound $round, int $score, string $reason, ?array $meta = null): PlayerRoundScore
    {
        return DB::transaction(function () use ($user, $round, $score, $reason, $meta): PlayerRoundScore {
            $existing = PlayerRoundScore::query()
                ->where('user_id', $user->id)
                ->where('game_round_id', $round->id)
                ->first();

            $delta = $score - (int) ($existing?->score ?? 0);

            $record = PlayerRoundScore::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'game_round_id' => $round->id,
                ],
                ['score' => max(0, $score)],
            );

            if ($delta !== 0 && Schema::hasTable('player_round_score_events')) {
                PlayerRoundScoreEvent::query()->create([
                    'player_round_score_id' => $record->id,
                    'delta' => $delta,
                    'reason' => $reason,
                    'meta' => $meta,
                    'created_at' => now(),
                ]);
            }

            return $record;
        });
    }
}
