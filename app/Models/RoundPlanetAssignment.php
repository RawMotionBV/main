<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoundPlanetAssignment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_round_id',
        'planet_id',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    public function planet(): BelongsTo
    {
        return $this->belongsTo(Planet::class);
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
