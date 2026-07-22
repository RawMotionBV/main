<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerProfile extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'current_sector_id',
        'commander_name',
        'faction_name',
        'level',
        'current_day',
        'experience',
        'successful_missions_since_day',
        'mining_available_at',
        'mission_available_at',
        'travel_available_at',
        'diplomacy_available_at',
        'combat_available_at',
        'onboarding_step',
        'onboarding_completed_at',
        'onboarding_reward_granted',
        'daily_reward_last_claimed_date',
        'daily_reward_cycle_index',
        'daily_reward_streak',
        'daily_reward_total_claims',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'current_day' => 'integer',
            'experience' => 'integer',
            'successful_missions_since_day' => 'integer',
            'mining_available_at' => 'datetime',
            'mission_available_at' => 'datetime',
            'travel_available_at' => 'datetime',
            'diplomacy_available_at' => 'datetime',
            'combat_available_at' => 'datetime',
            'onboarding_step' => 'integer',
            'onboarding_completed_at' => 'datetime',
            'onboarding_reward_granted' => 'boolean',
            'daily_reward_last_claimed_date' => 'date',
            'daily_reward_cycle_index' => 'integer',
            'daily_reward_streak' => 'integer',
            'daily_reward_total_claims' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currentSector(): BelongsTo
    {
        return $this->belongsTo(Sector::class, 'current_sector_id');
    }
}
