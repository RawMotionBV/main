<?php

namespace App\Models;

use App\Enums\PlanetBuildingSlotState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PlanetBuildingSlot extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'round_planet_assignment_id',
        'planet_id',
        'slot_index',
        'state',
        'unlocked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot_index' => 'integer',
            'state' => PlanetBuildingSlotState::class,
            'unlocked_at' => 'datetime',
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

    /**
     * @return HasOne<PlanetBuilding, $this>
     */
    public function building(): HasOne
    {
        return $this->hasOne(PlanetBuilding::class, 'planet_building_slot_id');
    }
}
