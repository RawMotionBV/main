<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanetBuilding extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'round_planet_assignment_id',
        'planet_id',
        'planet_building_slot_id',
        'building_definition_id',
        'level',
        'built_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'built_at' => 'datetime',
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

    public function slot(): BelongsTo
    {
        return $this->belongsTo(PlanetBuildingSlot::class, 'planet_building_slot_id');
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(BuildingDefinition::class, 'building_definition_id');
    }
}
