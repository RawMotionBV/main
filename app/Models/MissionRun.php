<?php

namespace App\Models;

use App\Enums\MissionRunOutcome;
use App\Enums\MissionRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MissionRun extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'mission_id',
        'status',
        'started_at',
        'ends_at',
        'outcome',
        'reward_credits',
        'reward_iron',
        'reward_crystal',
        'reward_gas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MissionRunStatus::class,
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'outcome' => MissionRunOutcome::class,
            'reward_credits' => 'integer',
            'reward_iron' => 'integer',
            'reward_crystal' => 'integer',
            'reward_gas' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class);
    }

    public function isReadyToResolve(): bool
    {
        return $this->status === MissionRunStatus::Active
            && $this->ends_at !== null
            && $this->ends_at->isPast();
    }
}
