<?php

namespace App\Policies;

use App\Models\Battle;
use App\Models\User;

class BattlePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Battle $battle): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $battle->participants()->where('user_id', $user->id)->exists();
    }
}
