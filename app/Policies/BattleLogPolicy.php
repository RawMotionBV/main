<?php

namespace App\Policies;

use App\Models\BattleLog;
use App\Models\User;

class BattleLogPolicy
{
    public function view(User $user, BattleLog $battleLog): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $battleLog->isParticipant($user);
    }
}
