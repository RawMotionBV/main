<?php

namespace App\Services\Tasks\Handlers;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\GameTaskGroup;
use App\Enums\TimedQueueType;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Buildings\BuildingQueueActivationService;
use App\Services\Buildings\BuildingQueueCompletionHandler;

final class BuildingGameTaskHandler implements GameTaskHandler
{
    public function __construct(
        private BuildingQueueActivationService $activation,
        private BuildingQueueCompletionHandler $completion,
    ) {}

    public function queueType(): TimedQueueType
    {
        return TimedQueueType::Building;
    }

    public function taskGroup(): GameTaskGroup
    {
        return GameTaskGroup::BuildingQueue;
    }

    public function canActivate(User $user, TimedQueueItem $item): bool
    {
        return $this->activation->canActivate($item);
    }

    public function complete(TimedQueueItem $item): void
    {
        $this->completion->complete($item);
    }

    public function auditCategory(): string
    {
        return 'building';
    }

    public function invalidActivationMessage(): string
    {
        return __('A queued build was cancelled because the target slot is no longer valid.');
    }
}
