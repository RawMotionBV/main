<?php

namespace App\Services\Tasks\Handlers;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\GameTaskGroup;
use App\Enums\TimedQueueType;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Defense\DefenseLayerRechargeService;

final class DefenseLayerRechargeGameTaskHandler implements GameTaskHandler
{
    public function __construct(
        private DefenseLayerRechargeService $recharge,
    ) {}

    public function queueType(): TimedQueueType
    {
        return TimedQueueType::DefenseLayerRecharge;
    }

    public function taskGroup(): GameTaskGroup
    {
        return GameTaskGroup::Combat;
    }

    public function canActivate(User $user, TimedQueueItem $item): bool
    {
        return true;
    }

    public function complete(TimedQueueItem $item): void
    {
        $this->recharge->completeRecharge($item);
    }

    public function auditCategory(): string
    {
        return 'defense_recharge';
    }

    public function invalidActivationMessage(): string
    {
        return __('Defense recharge task could not be activated.');
    }
}
