<?php

namespace App\Models;

use App\Enums\FleetStrikeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FleetStrike extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_round_id',
        'fleet_id',
        'origin_planet_id',
        'target_user_id',
        'target_planet_id',
        'timed_queue_item_id',
        'combat_timed_queue_item_id',
        'return_timed_queue_item_id',
        'battle_id',
        'status',
        'combat_outcome',
        'ship_ids',
        'ship_count',
        'attack_power_snapshot',
        'travel_seconds',
        'departs_at',
        'arrives_at',
        'returns_at',
        'combat_resolved_at',
        'meta',
        'result_payload',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => FleetStrikeStatus::class,
            'ship_ids' => 'array',
            'ship_count' => 'integer',
            'attack_power_snapshot' => 'integer',
            'travel_seconds' => 'integer',
            'departs_at' => 'datetime',
            'arrives_at' => 'datetime',
            'returns_at' => 'datetime',
            'combat_resolved_at' => 'datetime',
            'meta' => 'array',
            'result_payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
    }

    public function originPlanet(): BelongsTo
    {
        return $this->belongsTo(Planet::class, 'origin_planet_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function targetPlanet(): BelongsTo
    {
        return $this->belongsTo(Planet::class, 'target_planet_id');
    }

    public function combatTimedQueueItem(): BelongsTo
    {
        return $this->belongsTo(TimedQueueItem::class, 'combat_timed_queue_item_id');
    }

    public function returnTimedQueueItem(): BelongsTo
    {
        return $this->belongsTo(TimedQueueItem::class, 'return_timed_queue_item_id');
    }

    public function timedQueueItem(): BelongsTo
    {
        return $this->belongsTo(TimedQueueItem::class);
    }

    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }
}
