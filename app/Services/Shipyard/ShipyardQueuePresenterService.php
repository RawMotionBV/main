<?php

namespace App\Services\Shipyard;

use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\RoundPlanetAssignment;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Tasks\GameTaskManager;
use App\Support\QueueTimer;

final class ShipyardQueuePresenterService
{
    public function __construct(
        private GameTaskManager $gameTaskManager,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function presentForAssignment(User $user, RoundPlanetAssignment $assignment): array
    {
        $scopeMeta = ['planet_scope' => 'assignment:'.$assignment->id];
        $panel = $this->gameTaskManager->presentPanel($user, TimedQueueType::Shipyard, $scopeMeta);

        if ($panel['active'] !== null) {
            $activeItem = $this->activeItem($user, $scopeMeta);
            if ($activeItem !== null) {
                $panel['active']['quantity'] = $activeItem->quantity;
                $panel['active']['quantity_label'] = $this->quantityLabel($activeItem);
            }
        }

        $queuedItems = $this->queuedItems($user, $scopeMeta);
        foreach ($panel['queued'] as $index => &$row) {
            $item = $queuedItems[$index] ?? null;
            if ($item !== null) {
                $row['quantity'] = $item->quantity;
                $row['quantity_label'] = $this->quantityLabel($item);
            }
        }
        unset($row);

        return array_merge($panel, [
            'planet_id' => $assignment->planet_id,
            'assignment_id' => $assignment->id,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function dashboardSummary(User $user): ?array
    {
        $roundId = GameRound::active()?->id;
        if ($roundId === null) {
            return null;
        }

        $active = TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('queue_type', TimedQueueType::Shipyard)
            ->where('status', TimedQueueStatus::Active)
            ->where('game_round_id', $roundId)
            ->orderBy('completes_at')
            ->first();

        if ($active === null) {
            return null;
        }

        $meta = $active->meta ?? [];
        $planetId = (int) ($meta['planet_id'] ?? 0);
        $planetName = $planetId > 0 ? Planet::query()->whereKey($planetId)->value('name') : null;
        $remaining = QueueTimer::remainingSeconds($active);

        $queuedCount = TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('queue_type', TimedQueueType::Shipyard)
            ->where('status', TimedQueueStatus::Queued)
            ->where('game_round_id', $roundId)
            ->when(isset($meta['planet_scope']), fn ($q) => $q->where('meta->planet_scope', $meta['planet_scope']))
            ->count();

        return [
            'id' => $active->id,
            'title' => (string) ($meta['title'] ?? $active->subject_key),
            'quantity' => $active->quantity,
            'quantity_label' => $this->quantityLabel($active),
            'remaining_seconds' => $remaining,
            'remaining_label' => QueueTimer::formatRemaining($remaining),
            'progress_percent' => QueueTimer::progressPercent($active),
            'completes_label' => QueueTimer::completesLabel($active->completes_at),
            'planet_name' => $planetName,
            'planet_id' => $planetId,
            'queued_count' => $queuedCount,
        ];
    }

    /**
     * @param  array<string, mixed>  $scopeMeta
     * @return list<TimedQueueItem>
     */
    private function queuedItems(User $user, array $scopeMeta): array
    {
        return $this->gameTaskManager->rawQueuePanel($user, TimedQueueType::Shipyard, $scopeMeta)['queued']->all();
    }

    /**
     * @param  array<string, mixed>  $scopeMeta
     */
    private function activeItem(User $user, array $scopeMeta): ?TimedQueueItem
    {
        return $this->gameTaskManager->rawQueuePanel($user, TimedQueueType::Shipyard, $scopeMeta)['active'];
    }

    private function quantityLabel(TimedQueueItem $item): string
    {
        $qty = max(1, $item->quantity);

        return $qty > 1 ? __('× :n hulls', ['n' => $qty]) : __('× 1 hull');
    }
}
