<?php

namespace App\Services;

use App\Enums\PlayerWorldEventStatus;
use App\Models\EventLog;
use App\Models\PlayerResource;
use App\Models\PlayerWorldEvent;
use App\Models\User;
use App\Models\WorldEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorldEventEffectService
{
    public function miningPercentBonus(User $user): int
    {
        return (int) $this->aggregateEffect($user, 'mining_percent');
    }

    public function missionSuccessDelta(User $user): int
    {
        return (int) $this->aggregateEffect($user, 'mission_success_delta');
    }

    private function aggregateEffect(User $user, string $key): int
    {
        $total = 0;

        $user->playerWorldEvents()
            ->activeForEffects()
            ->get()
            ->each(function (PlayerWorldEvent $instance) use ($key, &$total): void {
                $value = $instance->effect[$key] ?? 0;
                $total += (int) $value;
            });

        return $total;
    }
}
