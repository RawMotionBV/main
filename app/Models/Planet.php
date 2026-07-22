<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Planet extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'sector_id',
        'name',
        'slug',
        'max_players',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_players' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    /**
     * @return HasMany<RoundPlanetAssignment, $this>
     */
    public function roundAssignments(): HasMany
    {
        return $this->hasMany(RoundPlanetAssignment::class);
    }

    /**
     * @return HasMany<PlanetBuildingSlot, $this>
     */
    public function buildingSlots(): HasMany
    {
        return $this->hasMany(PlanetBuildingSlot::class);
    }

    /**
     * @return HasMany<PlanetBuilding, $this>
     */
    public function buildings(): HasMany
    {
        return $this->hasMany(PlanetBuilding::class);
    }
}
