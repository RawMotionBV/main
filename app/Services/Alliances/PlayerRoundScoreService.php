<?php

namespace App\Services\Alliances;

use App\Models\GameRound;
use App\Models\User;
use App\Services\War\PlayerRoundScoreService as WarPlayerRoundScoreService;

/**
 * Thin adapter — authoritative scoring lives in {@see WarPlayerRoundScoreService}.
 */
final class PlayerRoundScoreService
{
    public function __construct(
        private WarPlayerRoundScoreService $warScores,
    ) {}

    public function scoreFor(User $user, GameRound $round): int
    {
        $row = $this->warScores->ensureScore($user, $round);

        return (int) ($row->points ?? $row->score ?? 0);
    }

    public function setScore(User $user, GameRound $round, int $score): \App\Models\PlayerRoundScore
    {
        $row = $this->warScores->ensureScore($user, $round);
        $current = (int) ($row->points ?? 0);
        $delta = $score - $current;
        if ($delta !== 0) {
            return $this->warScores->applyDelta($user, $round, $delta, 'alliance_sync', []);
        }

        return $row;
    }

    public function addScore(User $user, GameRound $round, int $delta): \App\Models\PlayerRoundScore
    {
        return $this->warScores->applyDelta($user, $round, $delta, 'alliance_sync', []);
    }

    public function syncFromProfileExperience(User $user, GameRound $round): \App\Models\PlayerRoundScore
    {
        return $this->warScores->ensureScore($user, $round);
    }
}
