<?php

namespace App\Support\Tasks;

use App\Enums\TimedQueueType;
use App\Models\TimedQueueItem;

/**
 * Ownership / scope resolution for universal game tasks (`timed_queue_items`).
 */
final class GameTaskScope
{
    /**
     * @return array{
     *     group: string,
     *     user_id: int,
     *     game_round_id: int|null,
     *     scope_key: string|null,
     *     planet_id: int|null,
     *     battle_id: int|null,
     *     owner_label: string
     * }
     */
    public static function fromItem(TimedQueueItem $item): array
    {
        $meta = $item->meta ?? [];
        $scopeKey = is_string($meta['planet_scope'] ?? null) ? $meta['planet_scope'] : null;
        $planetId = isset($meta['planet_id']) ? (int) $meta['planet_id'] : null;
        $battleId = isset($meta['battle_id']) ? (int) $meta['battle_id'] : null;

        $ownerLabel = match ($item->queue_type) {
            TimedQueueType::Research => __('Commander research'),
            TimedQueueType::Building => $planetId
                ? __('Planet :id construction', ['id' => $planetId])
                : __('Planet construction'),
            TimedQueueType::Shipyard => $planetId
                ? __('Planet #:id shipyard', ['id' => $planetId])
                : __('Fleet shipyard'),
        };

        return [
            'group' => $item->queue_type->value,
            'user_id' => (int) $item->user_id,
            'game_round_id' => $item->game_round_id !== null ? (int) $item->game_round_id : null,
            'scope_key' => $scopeKey,
            'planet_id' => $planetId,
            'battle_id' => $battleId,
            'owner_label' => $ownerLabel,
        ];
    }
}
