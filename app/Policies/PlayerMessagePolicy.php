<?php

namespace App\Policies;

use App\Models\BattleLog;
use App\Models\PlayerMessage;
use App\Models\User;

class PlayerMessagePolicy
{
    public function view(User $user, PlayerMessage $message): bool
    {
        return $message->user_id === $user->id;
    }

    public function update(User $user, PlayerMessage $message): bool
    {
        return $message->user_id === $user->id;
    }
}
