<?php

namespace App\Services\GameRounds;

/**
 * Default season-end reward rules (version one).
 */
final class SeasonRewardCatalog
{
    /**
     * @return array<string, array{label: string, rule: string, type: string, amount?: int, top_n?: int, title?: string}>
     */
    public static function definitions(): array
    {
        return [
            'champion_credits' => [
                'label' => 'Season champion — credits',
                'rule' => 'top_n_credits',
                'top_n' => 1,
                'type' => 'credits',
                'amount' => 5000,
            ],
            'podium_credits' => [
                'label' => 'Top 3 — credits',
                'rule' => 'top_n_credits',
                'top_n' => 3,
                'type' => 'credits',
                'amount' => 2000,
            ],
            'top10_credits' => [
                'label' => 'Top 10 — credits',
                'rule' => 'top_n_credits',
                'top_n' => 10,
                'type' => 'credits',
                'amount' => 750,
            ],
            'level_champion_title' => [
                'label' => 'Level champion — title',
                'rule' => 'top_n_level',
                'top_n' => 1,
                'type' => 'title',
                'title' => 'Season Vanguard',
            ],
            'participant_credits' => [
                'label' => 'Participation — credits',
                'rule' => 'all_participants',
                'type' => 'credits',
                'amount' => 250,
            ],
        ];
    }
}
