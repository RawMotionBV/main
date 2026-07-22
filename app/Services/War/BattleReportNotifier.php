<?php

namespace App\Services\War;

use App\Models\BattleLog;
use App\Services\Combat\CombatNotificationService;

final class BattleReportNotifier
{
    public function __construct(
        private readonly CombatNotificationService $combatNotifications,
    ) {}

    public function notifyParticipants(BattleLog $log): void
    {
        $this->combatNotifications->dispatchForBattle($log);
    }
}
