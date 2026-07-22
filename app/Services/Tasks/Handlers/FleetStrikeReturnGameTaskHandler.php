<?php

namespace App\Services\Tasks\Handlers;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\GameTaskGroup;
use App\Enums\TimedQueueType;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Combat\FleetStrikeReturnService;

final class FleetStrikeReturnGameTaskHandler implements GameTaskHandler
{
    public function __construct(
        private FleetStrikeReturnService $returnService,
    ) {}

    public function queueType(): TimedQueueType
    {
        return TimedQueueType::FleetStrikeReturn;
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
        return __('Fleet return leg could not be completed.');
    }
}
