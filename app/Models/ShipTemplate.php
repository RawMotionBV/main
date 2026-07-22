<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShipTemplate extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'ship_class',
        'max_health',
        'attack',
        'defense',
        'speed',
        'repair_cost_credits',
        'build_duration_minutes',
        'research_duration_minutes',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_health' => 'integer',
            'attack' => 'integer',
            'defense' => 'integer',
            'speed' => 'integer',
            'repair_cost_credits' => 'integer',
            'build_duration_minutes' => 'integer',
            'research_duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
