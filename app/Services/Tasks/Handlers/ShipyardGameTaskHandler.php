<?php

namespace App\Services\Tasks\Handlers;

use App\Contracts\Tasks\GameTaskHandler;
use App\Enums\GameTaskGroup;
use App\Enums\ShipStatus;
use App\Enums\TimedQueueType;
use App\Models\EventLog;
use App\Models\GameRound;
use App\Models\Ship;
use App\Models\ShipDefinition;
use App\Models\TimedQueueItem;
use App\Models\User;

final class ShipyardGameTaskHandler implements GameTaskHandler
{
    public function queueType(): TimedQueueType
    {
        return TimedQueueType::Shipyard;
    }

    public function taskGroup(): GameTaskGroup
    {
        return GameTaskGroup::ShipyardQueue;
    }

    public function canActivate(User $user, TimedQueueItem $item): bool
    {
        return true;
    }

    public function complete(TimedQueueItem $item): void
    {
        $definition = ShipDefinition::query()->find((int) $item->subject_key);
        if ($definition === null) {
            return;
        }

        $quantity = max(1, $item->quantity);
        $baseName = $definition->name;
        $snapshot = is_array($item->meta['ship_stats_snapshot'] ?? null)
            ? $item->meta['ship_stats_snapshot']
            : [];

        for ($i = 0; $i < $quantity; $i++) {
            Ship::query()->create([
                'user_id' => $item->user_id,
                'game_round_id' => $item->game_round_id ?? GameRound::active()?->id,
                'planet_id' => ($planetId = (int) ($item->meta['planet_id'] ?? 0)) > 0 ? $planetId : null,
                'fleet_id' => null,
                'name' => $quantity > 1 ? $baseName.' #'.($i + 1) : $baseName,
                'ship_class' => (string) ($item->meta['ship_class'] ?? $definition->ship_class),
                'status' => ShipStatus::Idle,
                'health' => (int) ($snapshot['max_health'] ?? $definition->max_health),
                'attack' => (int) ($snapshot['attack'] ?? $definition->attack),
                'defense' => (int) ($snapshot['defense'] ?? $definition->defense),
                'speed' => (int) ($snapshot['speed'] ?? $definition->speed),
                'repair_cost_credits' => (int) ($snapshot['repair_cost_credits'] ?? $definition->repair_cost_credits),
            ]);
        }

        $planetId = (int) ($item->meta['planet_id'] ?? 0);
        $planetNote = $planetId > 0
            ? __('Docked at planet hangar (#:id).', ['id' => $planetId])
            : null;

        EventLog::query()->create([
            'user_id' => $item->user_id,
            'category' => 'fleet',
            'title' => __('Shipyard: :name commissioned', ['name' => $definition->name]),
            'body' => trim(__(':count hull(s) moved to planetary hangar.', ['count' => $quantity]).' '.($planetNote ?? '')),
            'happened_at' => now(),
        ]);
    }

    public function auditCategory(): string
    {
        return 'fleet';
    }

    public function invalidActivationMessage(): string
    {
        return __('A queued ship order was cancelled because it could not be started.');
    }
}
