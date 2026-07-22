<?php

namespace App\Services\GameRounds;

use App\Models\SeasonRewardGrant;

final class SeasonRewardEligibilityService
{
    /**
     * @param  array<string, mixed>  $summary  Archived round summary JSON
     * @return list<array{reward_key: string, user_id: int, user_name: string|null, reward_type: string, reward_label: string, payload: array<string, mixed>}>
     */
    public function buildAssignments(array $summary, ?array $onlyKeys = null): array
    {
        $definitions = SeasonRewardCatalog::definitions();
        $assignments = [];

        foreach ($definitions as $key => $def) {
            if ($onlyKeys !== null && ! in_array($key, $onlyKeys, true)) {
                continue;
            }

            foreach ($this->usersForRule($summary, $def) as $user) {
                $assignments[] = [
                    'reward_key' => $key,
                    'user_id' => $user['user_id'],
                    'user_name' => $user['name'],
                    'reward_type' => $def['type'],
                    'reward_label' => $def['label'],
                    'payload' => $this->payloadFor($def),
                ];
            }
        }

        return $this->dedupeByUserAndKey($assignments);
    }

    /**
     * @param  array<string, mixed>  $def
     * @return list<array{user_id: int, name: string|null}>
     */
    private function usersForRule(array $summary, array $def): array
    {
        return match ($def['rule']) {
            'top_n_credits' => $this->sliceStandings(
                $summary['standings_snapshot']['by_credits'] ?? $summary['leaderboards']['top_credits'] ?? [],
                (int) ($def['top_n'] ?? 1),
            ),
            'top_n_level' => $this->sliceStandings(
                $summary['standings_snapshot']['by_level'] ?? $summary['leaderboards']['top_level'] ?? [],
                (int) ($def['top_n'] ?? 1),
            ),
            'all_participants' => collect($summary['participant_user_ids'] ?? [])
                ->map(fn ($id) => ['user_id' => (int) $id, 'name' => null])
                ->all(),
            default => [],
        };
    }

    /**
     * @param  list<array{user_id: int, name?: string|null}>  $rows
     * @return list<array{user_id: int, name: string|null}>
     */
    private function sliceStandings(array $rows, int $n): array
    {
        return collect($rows)
            ->take($n)
            ->map(fn ($r) => ['user_id' => (int) $r['user_id'], 'name' => $r['name'] ?? null])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $def
     * @return array<string, mixed>
     */
    private function payloadFor(array $def): array
    {
        return match ($def['type']) {
            'credits' => ['amount' => (int) ($def['amount'] ?? 0)],
            'title' => ['title' => (string) ($def['title'] ?? $def['label'])],
            'badge' => ['badge' => (string) ($def['badge'] ?? 'season')],
            default => [],
        };
    }

    /**
     * @param  list<array{reward_key: string, user_id: int, user_name: string|null, reward_type: string, reward_label: string, payload: array<string, mixed>}>  $assignments
     * @return list<array{reward_key: string, user_id: int, user_name: string|null, reward_type: string, reward_label: string, payload: array<string, mixed>}>
     */
    private function dedupeByUserAndKey(array $assignments): array
    {
        $seen = [];
        $out = [];
        foreach ($assignments as $row) {
            $k = $row['reward_key'].'-'.$row['user_id'];
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $out[] = $row;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return list<array{reward_key: string, user_id: int, user_name: string|null, reward_type: string, reward_label: string, payload: array<string, mixed>, status: string}>
     */
    public function previewWithStatus(int $gameRoundId, array $summary): array
    {
        $existing = SeasonRewardGrant::query()
            ->where('game_round_id', $gameRoundId)
            ->get()
            ->keyBy(fn (SeasonRewardGrant $g) => $g->reward_key.'-'.$g->user_id);

        return array_map(function (array $row) use ($existing) {
            $k = $row['reward_key'].'-'.$row['user_id'];
            $row['status'] = $existing->has($k) ? 'granted' : 'pending';

            return $row;
        }, $this->buildAssignments($summary));
    }
}
