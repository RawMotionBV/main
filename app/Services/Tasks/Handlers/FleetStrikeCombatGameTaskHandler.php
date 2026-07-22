<?php

namespace App\Services\Tasks\Handlers;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\GameTaskGroup;
use App\Enums\TimedQueueType;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Combat\FleetStrikeCombatResolutionService;

final class FleetStrikeCombatGameTaskHandler implements GameTaskHandler
{
    public function __construct(
        private FleetStrikeCombatResolutionService $resolution,
    ) {}

    public function queueType(): TimedQueueType
    {
        return TimedQueueType::FleetStrikeCombat;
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
        $strikeId = (int) ($item->meta['fleet_strike_id'] ?? $item->subject_key);
        $this->resolution->resolveByStrikeId($strikeId);
    }

    public function auditCategory(): string
    {
        return 'combat';
    }

    public function invalidActivationMessage(): string
    {
        return __('Fleet strike combat could not be executed.');
    }
}
