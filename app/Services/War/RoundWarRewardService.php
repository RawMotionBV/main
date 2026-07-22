<?php

namespace App\Services\War;

use App\Models\AllianceRoundActivation;
use App\Models\AllianceRoundReward;
use App\Models\GameRound;

final class RoundWarRewardService
{
    public function __construct(
        private readonly LeaderboardService $leaderboardService,
    ) {}

    /**
     * Grant season-end alliance benefits for the completed round.
     */
    public function grantForCompletedRound(GameRound $completedRound, ?GameRound $nextRound): void
    {
        $top = $this->leaderboardService->allianceBoard($completedRound, 1)->first();
        if (! $top) {
            return;
        }

        $allianceId = (int) $top->alliance_id;

        AllianceRoundReward::query()->create([
            'alliance_id' => $allianceId,
            'game_round_id' => $completedRound->id,
            'reward_type' => 'round_champion',
            'meta' => [
                'points' => $top->points,
                'rank' => $top->rank,
            ],
            'granted_at' => now(),
        ]);

        if ($nextRound) {
            AllianceRoundActivation::query()->updateOrCreate(
                [
                    'alliance_id' => $allianceId,
                    'game_round_id' => $nextRound->id,
                ],
                [
                    'next_round_fee_waived' => true,
                    'activated_at' => null,
                ],
            );
        }
    }
}
