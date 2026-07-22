<?php

namespace App\Services\Tasks\Handlers;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\GameTaskGroup;
use App\Enums\TimedQueueType;
use App\Models\EventLog;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Combat\FleetStrikeArrivalService;

final class FleetStrikeGameTaskHandler implements GameTaskHandler
{
    public function __construct(
        private FleetStrikeArrivalService $arrivalService,
    ) {}

    public function queueType(): TimedQueueType
    {
        return TimedQueueType::FleetStrike;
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
        $this->arrivalService->handleTransitComplete($item);

        EventLog::query()->create([
            'user_id' => $item->user_id,
            'category' => 'combat',
            'title' => __('Strike transit complete'),
            'body' => __('Engagement timer started — combat resolves automatically.'),
            'happened_at' => now(),
        ]);
    }

    public function auditCategory(): string
    {
        return 'combat';
    }

    public function invalidActivationMessage(): string
    {
        return __('Fleet strike transit could not be started.');
    }
}
