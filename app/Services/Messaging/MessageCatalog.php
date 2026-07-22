<?php

namespace App\Services\Messaging;

final class MessageCatalog
{
    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return ['announcement', 'round', 'reward', 'support', 'maintenance', 'event', 'warning', 'update', 'battle_report'];
    }

    /**
     * @return list<string>
     */
    public static function audienceTypes(): array
    {
        return ['all_players', 'active_players', 'current_round_participants', 'specific_users'];
    }
}
