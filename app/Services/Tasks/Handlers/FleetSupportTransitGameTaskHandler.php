<?php

namespace App\Services\Tasks\Handlers;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\GameTaskGroup;
use App\Enums\TimedQueueType;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Combat\FleetSupportArrivalService;

final class FleetSupportTransitGameTaskHandler implements GameTaskHandler
{
    public function __construct(
        private FleetSupportArrivalService $arrival,
    ) {}

    public function queueType(): TimedQueueType
    {
        return TimedQueueType::FleetSupportTransit;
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
        $this->arrival->handleTransitComplete($item);
    }

    public function auditCategory(): string
    {
        return 'combat';
    }

    public function invalidActivationMessage(): string
    {
        return __('Support fleet transit could not complete.');
    }
}
