<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipDefinition extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'name',
        'ship_class',
        'max_health',
        'attack',
        'defense',
        'speed',
        'repair_cost_credits',
        'cost_json',
        'build_seconds',
        'prerequisite_research_ids',
        'ship_template_id',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cost_json' => 'array',
            'build_seconds' => 'integer',
            'prerequisite_research_ids' => 'array',
            'max_health' => 'integer',
            'attack' => 'integer',
            'defense' => 'integer',
            'speed' => 'integer',
            'repair_cost_credits' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function shipTemplate(): BelongsTo
    {
        return $this->belongsTo(ShipTemplate::class);
    }

    /**
     * @return array<string, int>
     */
    public function normalizedCosts(): array
    {
        return \App\Support\ResourceMap::normalizeAmounts($this->cost_json ?? []);
    }
}
