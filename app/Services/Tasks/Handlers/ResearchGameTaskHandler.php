<?php

namespace App\Services\Tasks\Handlers;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\GameTaskGroup;
use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\GameRound;
use App\Models\ResearchDefinition;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Queues\ResearchEffectService;

final class ResearchGameTaskHandler implements GameTaskHandler
{
    public function __construct(
        private ResearchEffectService $researchEffects,
    ) {}

    public function queueType(): TimedQueueType
    {
        return TimedQueueType::Research;
    }

    public function taskGroup(): GameTaskGroup
    {
        return GameTaskGroup::ResearchQueue;
    }

    public function canActivate(User $user, TimedQueueItem $item): bool
    {
        $definition = ResearchDefinition::query()->find((int) $item->subject_key);
        if ($definition === null) {
            return false;
        }

        $roundId = $item->game_round_id ?? GameRound::active()?->id;

        foreach ($definition->prerequisiteIds() as $prerequisiteId) {
            $completed = TimedQueueItem::query()
                ->where('user_id', $user->id)
                ->where('queue_type', TimedQueueType::Research)
                ->where('subject_key', (string) $prerequisiteId)
                ->where('status', TimedQueueStatus::Completed)
                ->when($roundId !== null, fn ($q) => $q->where('game_round_id', $roundId))
                ->exists();

            if (! $completed) {
                return false;
            }
        }

        return true;
    }

    public function complete(TimedQueueItem $item): void
    {
        $definition = ResearchDefinition::query()->find((int) $item->subject_key);
        if ($definition === null) {
            return;
        }

        $effect = is_array($item->meta['effect_json'] ?? null)
            ? $item->meta['effect_json']
            : $definition->effect_json;

        $user = User::query()->find($item->user_id);
        if ($user !== null) {
            $this->researchEffects->apply($user, $definition, $effect);
        }
    }

    public function auditCategory(): string
    {
        return 'research';
    }

    public function invalidActivationMessage(): string
    {
        return __('A queued project was cancelled because prerequisites were no longer satisfied.');
    }
}
