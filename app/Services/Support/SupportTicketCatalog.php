<?php

namespace App\Services\Support;

final class SupportTicketCatalog
{
    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return ['feedback', 'bug', 'support'];
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return ['new', 'open', 'in_review', 'waiting_for_player', 'resolved', 'closed'];
    }

    /**
     * @return list<string>
     */
    public static function priorities(): array
    {
        return ['low', 'normal', 'high', 'urgent'];
    }

    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return [
            'onboarding',
            'missions',
            'mines',
            'combat',
            'factions',
            'economy_balance',
            'account_support',
            'round_reset',
            'ui_ux',
            'suggestion_feature',
            'bug_general',
        ];
    }

    /**
     * @return list<string>
     */
    public static function gameAreas(): array
    {
        return ['command', 'missions', 'mining', 'combat', 'diplomacy', 'sectors', 'rounds', 'account', 'ui'];
    }
}
