<?php

namespace App\Contracts\Tasks;

use App\Enums\GameTaskGroup;
use App\Enums\TimedQueueType;
use App\Models\TimedQueueItem;
use App\Models\User;

interface GameTaskHandler
{
    public function queueType(): TimedQueueType;

    public function taskGroup(): GameTaskGroup;

    /**
     * Whether a queued item may become active (domain prerequisites / slot state).
     */
    public function canActivate(User $user, TimedQueueItem $item): bool;

    /**
     * Apply domain effects after the generic engine marks the task completed.
     */
    public function complete(TimedQueueItem $item): void;

    /**
     * Short audit category for event logs when activation fails.
     */
    public function auditCategory(): string;

    /**
     * Player-facing reason when a queued task is auto-cancelled before activation.
     */
    public function invalidActivationMessage(): string;
}
