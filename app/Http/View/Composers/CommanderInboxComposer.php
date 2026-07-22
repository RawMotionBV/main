<?php

namespace App\Http\View\Composers;

use App\Models\User;
use App\Services\Combat\CombatNotificationService;
use App\Services\Messaging\InboxUnreadService;
use Illuminate\View\View;

final class CommanderInboxComposer
{
    public function __construct(
        private readonly InboxUnreadService $inboxUnread,
        private readonly CombatNotificationService $combatNotifications,
    ) {}

    public function compose(View $view): void
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return;
        }

        $view->with('unreadInboxCount', $this->inboxUnread->unreadInboxCount($user));
        $view->with('unreadBattleCount', $this->inboxUnread->unreadBattleCount($user));
        $view->with('combatUrgentAlert', $this->combatNotifications->latestUrgentUnderAttackAlert($user));
    }
}
