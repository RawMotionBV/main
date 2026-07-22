<?php

namespace App\Services\Messaging;

use App\Models\PlayerMessage;
use App\Models\User;
use App\Services\Combat\CombatNotificationService;

final class InboxUnreadService
{
    public function unreadInboxCount(User $user): int
    {
        return PlayerMessage::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    public function unreadBattleCount(User $user): int
    {
        return app(CombatNotificationService::class)->unreadBattleCount($user);
    }
}
