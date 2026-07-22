<?php

namespace App\Models;

use App\Enums\DefenseLayerState;
use App\Enums\DefenseLayerType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanetDefenseLayer extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'round_planet_assignment_id',
        'planet_id',
        'planet_building_id',
        'layer_key',
        'layer_type',
        'state',
        'max_hp',
        'current_hp',
        'level',
        'recharge_timed_queue_item_id',
        'recharges_at',
        'combat_stats',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'layer_type' => DefenseLayerType::class,
            'state' => DefenseLayerState::class,
            'max_hp' => 'integer',
            'current_hp' => 'integer',
            'level' => 'integer',
            'recharges_at' => 'datetime',
            'combat_stats' => 'array',
            'meta' => 'array',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(RoundPlanetAssignment::class, 'round_planet_assignment_id');
    }

    public function planet(): BelongsTo
    {
        return $this->belongsTo(Planet::class);
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(PlanetBuilding::class, 'planet_building_id');
    }

    public function rechargeQueueItem(): BelongsTo
    {
        return $this->belongsTo(TimedQueueItem::class, 'recharge_timed_queue_item_id');
    }
}
