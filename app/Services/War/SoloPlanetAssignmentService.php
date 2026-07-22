<?php

namespace App\Services\War;

use App\Models\GameRound;
use App\Models\Planet;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SoloPlanetAssignmentService
{
    public function __construct(
        private readonly PlayerRoundScoreService $scoreService,
    ) {}

    /**
     * Assign the player to a random planet with capacity if not already assigned.
     */
    public function ensureAssigned(User $user, ?GameRound $round = null): ?RoundPlanetAssignment
    {
        $round = $round ?? GameRound::active();
        if (! $round) {
            return null;
        }

        $existing = RoundPlanetAssignment::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->first();

        if ($existing) {
            $this->scoreService->ensureScore($user, $round);

            return $existing->load('planet');
        }

        $planetId = Planet::query()
            ->where('is_active', true)
            ->whereRaw(
                '(select count(*) from round_planet_assignments rpa where rpa.planet_id = planets.id and rpa.game_round_id = ?) < planets.max_players',
                [$round->id]
            )
            ->inRandomOrder()
            ->value('id');

        if (! $planetId) {
            return null;
        }

        return DB::transaction(function () use ($user, $round, $planetId): RoundPlanetAssignment {
            $assignment = RoundPlanetAssignment::query()->create([
                'user_id' => $user->id,
                'game_round_id' => $round->id,
                'planet_id' => $planetId,
            ]);

            $this->scoreService->ensureScore($user, $round);

            return $assignment->load('planet');
        });
    }
}
