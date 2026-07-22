<?php

namespace App\Services\War;

use App\Models\GameRound;
use App\Models\PlayerRoundScore;
use App\Models\PlayerRoundScoreEvent;
use App\Models\User;
use App\Services\Season\SeasonalAssetScoreService;
use Illuminate\Support\Facades\DB;

final class PlayerRoundScoreService
{
    public function __construct(
        private SeasonalAssetScoreService $assetScores,
    ) {}
    /**
     * Ensure a score row exists for the round with base_points applied once.
     */
    public function ensureScore(User $user, GameRound $round): PlayerRoundScore
    {
        $existing = PlayerRoundScore::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $base = $this->computeBaseScore($user, $round);

        return DB::transaction(function () use ($user, $round, $base): PlayerRoundScore {
            $score = PlayerRoundScore::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'game_round_id' => $round->id,
                ],
                [
                    'base_points' => $base,
                    'points' => $base,
                    'score' => $base,
                ],
            );

            if ($score->wasRecentlyCreated) {
                PlayerRoundScoreEvent::query()->create([
                    'player_round_score_id' => $score->id,
                    'delta' => $base,
                    'reason' => 'base_score',
                    'meta' => ['base_points' => $base],
                    'created_at' => now(),
                ]);
            }

            return $score;
        });
    }

    /**
     * Authoritative mutation path for round points.
     *
     * @param  array<string, mixed>|null  $meta
     */
    public function applyDelta(User $user, GameRound $round, int $delta, string $reason, ?array $meta = null): PlayerRoundScore
    {
        if ($delta === 0) {
            return $this->ensureScore($user, $round);
        }

        return DB::transaction(function () use ($user, $round, $delta, $reason, $meta): PlayerRoundScore {
            $score = $this->ensureScore($user, $round);

            /** @var PlayerRoundScore $locked */
            $locked = PlayerRoundScore::query()->whereKey($score->id)->lockForUpdate()->firstOrFail();

            $locked->increment('points', $delta);
            if (\Illuminate\Support\Facades\Schema::hasColumn('player_round_scores', 'score')) {
                $locked->increment('score', $delta);
            }

            PlayerRoundScoreEvent::query()->create([
                'player_round_score_id' => $locked->id,
                'delta' => $delta,
                'reason' => $reason,
                'meta' => $meta,
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function computeBaseScore(User $user, ?GameRound $round = null): int
    {
        $round ??= GameRound::active();

        return $this->assetScores->computeAssetPoints($user, $round);
    }
}
