<?php

namespace App\Services\Alliances;

use App\Models\Alliance;
use App\Models\AllianceMember;
use App\Models\GameRound;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alliance standings use a live SUM of member player_round_scores (not a cached total column).
 * Tie-break: higher points → earlier member join → lower alliance id.
 */
final class AllianceLeaderboardService
{
    /**
     * @return Collection<int, array{rank: int, alliance: Alliance, points: int, member_count: int}>
     */
    public function forRound(GameRound $round, ?int $sectorId = null, int $limit = 20): Collection
    {
        $query = Alliance::query()
            ->where('game_round_id', $round->id)
            ->whereNotNull('activation_paid_at');

        if ($sectorId !== null) {
            $query->where('sector_id', $sectorId);
        }

        $alliances = $query->with(['sector:id,name', 'founder:id,name'])->get();

        $memberUserIds = AllianceMember::query()
            ->whereIn('alliance_id', $alliances->pluck('id'))
            ->whereNull('left_at')
            ->get(['alliance_id', 'user_id'])
            ->groupBy('alliance_id');

        $scoreColumns = ['user_id'];
        if (Schema::hasColumn('player_round_scores', 'points')) {
            $scoreColumns[] = 'points';
        }
        if (Schema::hasColumn('player_round_scores', 'score')) {
            $scoreColumns[] = 'score';
        }

        $scores = DB::table('player_round_scores')
            ->where('game_round_id', $round->id)
            ->whereIn('user_id', $memberUserIds->flatten(1)->pluck('user_id')->unique())
            ->get($scoreColumns)
            ->keyBy('user_id');

        $rows = $alliances->map(function (Alliance $alliance) use ($memberUserIds, $scores): array {
            $ids = $memberUserIds->get($alliance->id, collect())->pluck('user_id');
            $points = $ids->sum(fn ($uid) => (int) ($scores->get($uid)?->points ?? $scores->get($uid)?->score ?? 0));
            $earliestJoin = AllianceMember::query()
                ->where('alliance_id', $alliance->id)
                ->whereNull('left_at')
                ->min('joined_at');

            return [
                'alliance' => $alliance,
                'points' => $points,
                'member_count' => $ids->count(),
                'earliest_join' => $earliestJoin ? \Illuminate\Support\Carbon::parse($earliestJoin) : $alliance->created_at,
            ];
        });

        $sorted = $rows->sort(function (array $a, array $b): int {
            if ($a['points'] !== $b['points']) {
                return $b['points'] <=> $a['points'];
            }

            $aJoin = $a['earliest_join'] ?? null;
            $bJoin = $b['earliest_join'] ?? null;
            if ($aJoin && $bJoin && ! $aJoin->equalTo($bJoin)) {
                return $aJoin <=> $bJoin;
            }

            return $a['alliance']->id <=> $b['alliance']->id;
        })->values();

        $rank = 1;

        return $sorted->take($limit)->map(function (array $row) use (&$rank) {
            return [
                'rank' => $rank++,
                'alliance' => $row['alliance'],
                'points' => $row['points'],
                'member_count' => $row['member_count'],
            ];
        });
    }

    public function pointsForAlliance(Alliance $alliance): int
    {
        $userIds = $alliance->activeMembers()->pluck('user_id');

        if ($userIds->isEmpty()) {
            return 0;
        }

        return (int) DB::table('player_round_scores')
            ->where('game_round_id', $alliance->game_round_id)
            ->whereIn('user_id', $userIds)
            ->sum('score');
    }

    /**
     * Tie-break: higher points, then earlier alliance join (or score row created_at).
     *
     * @return Collection<int, array{rank: int, user_id: int, name: string, points: int, tie_at: \Illuminate\Support\Carbon|null}>
     */
    public function playerBoard(GameRound $round, ?int $sectorId = null, int $limit = 50): Collection
    {
        $query = DB::table('player_round_scores')
            ->where('player_round_scores.game_round_id', $round->id)
            ->join('users', 'users.id', '=', 'player_round_scores.user_id')
            ->leftJoin('alliance_members', function ($join) use ($round) {
                $join->on('alliance_members.user_id', '=', 'player_round_scores.user_id')
                    ->where('alliance_members.game_round_id', '=', $round->id)
                    ->whereNull('alliance_members.left_at');
            })
            ->leftJoin('alliances', 'alliances.id', '=', 'alliance_members.alliance_id')
            ->select([
                'player_round_scores.user_id',
                'player_round_scores.score as points',
                'users.name',
                'alliance_members.joined_at as member_joined_at',
                'player_round_scores.created_at as score_created_at',
                'alliances.sector_id',
            ]);

        if ($sectorId !== null) {
            $query->where('alliances.sector_id', $sectorId);
        }

        $rows = $query
            ->orderByDesc('player_round_scores.score')
            ->orderBy('member_joined_at')
            ->orderBy('player_round_scores.created_at')
            ->orderBy('player_round_scores.user_id')
            ->limit($limit)
            ->get();

        $rank = 1;

        return collect($rows)->map(function ($row) use (&$rank) {
            return [
                'rank' => $rank++,
                'user_id' => (int) $row->user_id,
                'name' => (string) $row->name,
                'points' => (int) $row->points,
                'tie_at' => $row->member_joined_at ? \Illuminate\Support\Carbon::parse($row->member_joined_at) : \Illuminate\Support\Carbon::parse($row->score_created_at),
            ];
        });
    }
}
