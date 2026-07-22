<?php

namespace App\Models;

use App\Enums\MissionRiskLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mission extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'duration_minutes',
        'reward_credits',
        'reward_iron',
        'reward_crystal',
        'reward_gas',
        'risk_level',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'reward_credits' => 'integer',
            'reward_iron' => 'integer',
            'reward_crystal' => 'integer',
            'reward_gas' => 'integer',
            'risk_level' => MissionRiskLevel::class,
            'is_active' => 'boolean',
        ];
    }

    public function missionRuns(): HasMany
    {
        return $this->hasMany(MissionRun::class);
    }
}
