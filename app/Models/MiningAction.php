<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MiningAction extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'title',
        'detail',
        'resource_output_type',
        'production_amount',
        'cooldown_minutes',
        'build_duration_minutes',
        'research_duration_minutes',
        'upgrade_duration_minutes',
        'unlock_commander_level',
        'rewards',
        'costs',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_amount' => 'integer',
            'cooldown_minutes' => 'integer',
            'build_duration_minutes' => 'integer',
            'research_duration_minutes' => 'integer',
            'upgrade_duration_minutes' => 'integer',
            'unlock_commander_level' => 'integer',
            'rewards' => 'array',
            'costs' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function definitionArray(): array
    {
        return [
            'title' => $this->title,
            'detail' => $this->detail,
            'cooldown_minutes' => $this->cooldown_minutes,
            'rewards' => $this->rewards ?? [],
            'costs' => $this->costs ?? [],
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
