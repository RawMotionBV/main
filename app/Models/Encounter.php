<?php

namespace App\Models;

use App\Enums\SectorDangerLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Encounter extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'description',
        'encounter_type',
        'danger_level',
        'enemy_power_base',
        'reward_credits',
        'reward_iron',
        'reward_crystal',
        'reward_gas',
        'penalty_credits',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'danger_level' => SectorDangerLevel::class,
            'enemy_power_base' => 'integer',
            'reward_credits' => 'integer',
            'reward_iron' => 'integer',
            'reward_crystal' => 'integer',
            'reward_gas' => 'integer',
            'penalty_credits' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function encounterRuns(): HasMany
    {
        return $this->hasMany(EncounterRun::class);
    }
}
