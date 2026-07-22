<?php

namespace App\Services\War;

use App\Models\AllianceMember;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\PlayerProfile;
use App\Models\PlayerRoundScore;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class LeaderboardService
{
    public function __construct(
        private readonly PlayerRoundScoreService $scoreService,
    ) {}

    /**
     * @return Collection<int, object{user_id: int, name: string, points: int, rank: int}>
     */
    public function playerBoard(GameRound $round, int $limit = 50): Collection
    {
        $rows = PlayerRoundScore::query()
            ->where('game_round_id', $round->id)
            ->join('users', 'users.id', '=', 'player_round_scores.user_id')
            ->orderByDesc('player_round_scores.points')
            ->orderBy('users.name')
            ->orderBy('player_round_scores.user_id')
            ->select([
                'player_round_scores.user_id',
                'player_round_scores.points',
                'users.name',
            ])
            ->limit($limit)
            ->get();

        return $this->withRanks($rows, 'user_id');
    }

    /**
     * Alliance points = sum of member player points (no planet double-count).
     *
     * @return Collection<int, object{alliance_id: int, name: string, points: int, rank: int}>
     */
    public function allianceBoard(GameRound $round, int $limit = 50): Collection
    {
        $memberSums = AllianceMember::query()
            ->join('player_round_scores', 'player_round_scores.user_id', '=', 'alliance_members.user_id')
            ->where('player_round_scores.game_round_id', $round->id)
            ->groupBy('alliance_members.alliance_id')
            ->selectRaw('alliance_members.alliance_id as alliance_id, SUM(player_round_scores.points) as points');

        $rows = DB::table('alliances')
            ->joinSub($memberSums, 'member_totals', 'member_totals.alliance_id', '=', 'alliances.id')
            ->when($round->id, fn ($q) => $q->where(function ($query) use ($round) {
                $query->where('alliances.game_round_id', $round->id)
                    ->orWhereNull('alliances.game_round_id');
            }))
            ->orderByDesc('member_totals.points')
            ->orderBy('alliances.name')
            ->orderBy('alliances.id')
            ->select([
                'alliances.id as alliance_id',
                'alliances.name',
                'member_totals.points',
            ])
            ->limit($limit)
            ->get();

        return $this->withRanks($rows, 'alliance_id');
    }

    /**
     * Planet pool = sum of assigned players' round points.
     *
     * @return Collection<int, object{planet_id: int, name: string, points: int, rank: int}>
     */
    public function planetBoard(GameRound $round, int $limit = 50): Collection
    {
        $rows = RoundPlanetAssignment::query()
            ->where('round_planet_assignments.game_round_id', $round->id)
            ->join('planets', 'planets.id', '=', 'round_planet_assignments.planet_id')
            ->join('player_round_scores', function ($join) use ($round) {
                $join->on('player_round_scores.user_id', '=', 'round_planet_assignments.user_id')
                    ->where('player_round_scores.game_round_id', '=', $round->id);
            })
            ->groupBy('planets.id', 'planets.name')
            ->orderByDesc(DB::raw('SUM(player_round_scores.points)'))
            ->orderBy('planets.name')
            ->orderBy('planets.id')
            ->select([
                'planets.id as planet_id',
                'planets.name',
                DB::raw('SUM(player_round_scores.points) as points'),
            ])
            ->limit($limit)
            ->get();

        return $this->withRanks($rows, 'planet_id');
    }

    public function displayNameForUser(int $userId): string
    {
        $commander = PlayerProfile::query()->where('user_id', $userId)->value('commander_name');

        return $commander ?: (string) User::query()->whereKey($userId)->value('name');
    }

    /**
     * @param  Collection<int, mixed>  $rows
     * @return Collection<int, object>
     */
    private function withRanks(Collection $rows, string $idKey): Collection
    {
        $rank = 1;

        return $rows->map(function ($row) use (&$rank, $idKey) {
            $row->rank = $rank++;
            $row->points = (int) $row->points;

            return $row;
        });
    }
}
