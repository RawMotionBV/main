<?php

namespace App\Models;

use App\Enums\FleetSupportMissionStatus;
use App\Enums\FleetSupportMissionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FleetSupportMission extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_round_id',
        'mission_type',
        'fleet_id',
        'origin_planet_id',
        'beneficiary_user_id',
        'target_planet_id',
        'fleet_strike_id',
        'timed_queue_item_id',
        'return_timed_queue_item_id',
        'status',
        'ship_ids',
        'ship_count',
        'power_snapshot',
        'travel_seconds',
        'departs_at',
        'arrives_at',
        'defense_deadline_at',
        'applied_at',
        'result_payload',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mission_type' => FleetSupportMissionType::class,
            'status' => FleetSupportMissionStatus::class,
            'ship_ids' => 'array',
            'ship_count' => 'integer',
            'power_snapshot' => 'integer',
            'travel_seconds' => 'integer',
            'departs_at' => 'datetime',
            'arrives_at' => 'datetime',
            'defense_deadline_at' => 'datetime',
            'applied_at' => 'datetime',
            'result_payload' => 'array',
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(User::class, 'beneficiary_user_id');
    }

    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
    }

    public function originPlanet(): BelongsTo
    {
        return $this->belongsTo(Planet::class, 'origin_planet_id');
    }

    public function targetPlanet(): BelongsTo
    {
        return $this->belongsTo(Planet::class, 'target_planet_id');
    }

    public function fleetStrike(): BelongsTo
    {
        return $this->belongsTo(FleetStrike::class);
    }

    public function timedQueueItem(): BelongsTo
    {
        return $this->belongsTo(TimedQueueItem::class);
    }

    public function returnTimedQueueItem(): BelongsTo
    {
        return $this->belongsTo(TimedQueueItem::class, 'return_timed_queue_item_id');
    }
}
