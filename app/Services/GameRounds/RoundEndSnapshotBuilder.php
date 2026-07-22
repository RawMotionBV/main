<?php

namespace App\Services\GameRounds;

use App\Models\Faction;
use App\Models\GameRound;
use App\Models\MissionRun;
use App\Models\PlayerFactionReputation;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Support\ResourceMap;
use Illuminate\Support\Facades\DB;

/**
 * Builds immutable round-end snapshots from live data (called before player reset).
 */
final class RoundEndSnapshotBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(GameRound $round): array
    {
        $topCredits = $this->rankedCredits(20);
        $topLevel = $this->rankedLevel(20);
        $topFactions = $this->topFactions(5);
        $economy = $this->economyTotals();

        $champion = $topCredits[0] ?? null;
        $levelLeader = $topLevel[0] ?? null;

        return [
            'round' => [
                'id' => $round->id,
                'name' => $round->name,
                'sequence' => $round->sequence,
                'start_at' => $round->start_at?->toIso8601String(),
                'end_at' => $round->end_at?->toIso8601String(),
                'duration_weeks' => $round->duration_weeks,
                'status' => $round->lifecycleLabel(),
                'notes' => $round->notes,
            ],
            'totals' => [
                'players' => PlayerProfile::query()->count(),
                'mission_runs' => MissionRun::query()->count(),
                'completed_missions' => MissionRun::query()->where('status', 'completed')->count(),
            ],
            'economy' => $economy,
            'standings_snapshot' => [
                'by_credits' => $topCredits,
                'by_level' => $topLevel,
            ],
            'leaderboards' => [
                'top_credits' => array_slice($topCredits, 0, 10),
                'top_level' => array_slice($topLevel, 0, 10),
            ],
            'factions' => [
                'top_by_reputation' => $topFactions,
            ],
            'highlights' => [
                'champion' => $champion ? [
                    'user_id' => $champion['user_id'],
                    'name' => $champion['name'],
                    'credits' => $champion['credits'],
                ] : null,
                'level_leader' => $levelLeader ? [
                    'user_id' => $levelLeader['user_id'],
                    'name' => $levelLeader['name'],
                    'level' => $levelLeader['level'],
                ] : null,
                'leading_faction' => $topFactions[0] ?? null,
                'narrative' => $this->narrative($round, $champion, $levelLeader, $topFactions[0] ?? null),
            ],
            'participant_user_ids' => PlayerProfile::query()->pluck('user_id')->all(),
            'snapshot_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return list<array{rank: int, user_id: int, name: string|null, credits: int}>
     */
    private function rankedCredits(int $limit): array
    {
        $rows = PlayerResource::query()
            ->orderByDesc('electricity')
            ->limit($limit)
            ->with('user:id,name')
            ->get();

        $out = [];
        $rank = 1;
        foreach ($rows as $r) {
            $out[] = [
                'rank' => $rank++,
                'user_id' => $r->user_id,
                'name' => $r->user?->name,
                'credits' => (int) $r->electricity,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{rank: int, user_id: int, name: string|null, level: int, experience: int}>
     */
    private function rankedLevel(int $limit): array
    {
        $rows = PlayerProfile::query()
            ->orderByDesc('level')
            ->orderByDesc('experience')
            ->limit($limit)
            ->with('user:id,name')
            ->get();

        $out = [];
        $rank = 1;
        foreach ($rows as $p) {
            $out[] = [
                'rank' => $rank++,
                'user_id' => $p->user_id,
                'name' => $p->user?->name,
                'level' => $p->level,
                'experience' => $p->experience,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{faction_id: int, name: string, total_reputation: int, members: int}>
     */
    private function topFactions(int $limit): array
    {
        if (! DB::getSchemaBuilder()->hasTable('player_faction_reputations')) {
            return [];
        }

        return PlayerFactionReputation::query()
            ->select('faction_id', DB::raw('SUM(reputation_value) as total_reputation'), DB::raw('COUNT(*) as members'))
            ->groupBy('faction_id')
            ->orderByDesc('total_reputation')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                $faction = Faction::query()->find($row->faction_id);

                return [
                    'faction_id' => (int) $row->faction_id,
                    'name' => $faction?->name ?? __('Unknown'),
                    'total_reputation' => (int) $row->total_reputation,
                    'members' => (int) $row->members,
                ];
            })
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function economyTotals(): array
    {
        $totals = [];
        foreach (ResourceMap::keys() as $key) {
            $totals['total_'.$key] = (int) PlayerResource::query()->sum($key);
        }

        return $totals;
    }

    /**
     * @param  array<string, mixed>|null  $champion
     * @param  array<string, mixed>|null  $levelLeader
     * @param  array<string, mixed>|null  $faction
     */
    private function narrative(GameRound $round, ?array $champion, ?array $levelLeader, ?array $faction): string
    {
        $parts = [__('Season :name concluded after :w weeks.', ['name' => $round->name, 'w' => $round->duration_weeks])];
        if ($champion) {
            $parts[] = __('Economy leader :name finished with :c credits.', ['name' => $champion['name'], 'c' => number_format($champion['credits'])]);
        }
        if ($levelLeader && ($levelLeader['user_id'] ?? null) !== ($champion['user_id'] ?? null)) {
            $parts[] = __('Highest commander level: :name (L:level).', ['name' => $levelLeader['name'], 'level' => $levelLeader['level']]);
        }
        if ($faction) {
            $parts[] = __('Strongest faction by reputation: :name.', ['name' => $faction['name']]);
        }

        return implode(' ', $parts);
    }
}
