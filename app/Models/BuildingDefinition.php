<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BuildingDefinition extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'name',
        'description',
        'max_level',
        'cost_json',
        'build_seconds',
        'prerequisites',
        'effects_json',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_level' => 'integer',
            'cost_json' => 'array',
            'build_seconds' => 'array',
            'prerequisites' => 'array',
            'effects_json' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<PlanetBuilding, $this>
     */
    public function planetBuildings(): HasMany
    {
        return $this->hasMany(PlanetBuilding::class);
    }
}
