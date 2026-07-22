<?php

namespace App\Services\Tasks\Handlers;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\GameTaskGroup;
use App\Enums\TimedQueueType;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Combat\FleetSupportReturnService;

final class FleetSupportReturnGameTaskHandler implements GameTaskHandler
{
    public function __construct(
        private FleetSupportReturnService $returnService,
    ) {}

    public function queueType(): TimedQueueType
    {
        return TimedQueueType::FleetSupportReturn;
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
        $this->returnService->handleReturnComplete($item);
    }

    public function auditCategory(): string
    {
        return 'combat';
    }

    public function invalidActivationMessage(): string
    {
        return __('Support return leg could not complete.');
    }
}
