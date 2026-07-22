<?php

namespace App\Models;

use App\Enums\EncounterOutcome;
use App\Enums\EncounterRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EncounterRun extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'encounter_id',
        'sector_id',
        'status',
        'outcome',
        'player_power',
        'enemy_power',
        'reward_credits',
        'reward_iron',
        'reward_crystal',
        'reward_gas',
        'summary',
        'started_at',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EncounterRunStatus::class,
            'outcome' => EncounterOutcome::class,
            'player_power' => 'integer',
            'enemy_power' => 'integer',
            'reward_credits' => 'integer',
            'reward_iron' => 'integer',
            'reward_crystal' => 'integer',
            'reward_gas' => 'integer',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }
}
