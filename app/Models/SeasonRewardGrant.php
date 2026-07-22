<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeasonRewardGrant extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'game_round_id',
        'user_id',
        'reward_key',
        'reward_type',
        'reward_label',
        'payload',
        'granted_by_user_id',
        'granted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'granted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<GameRound, $this>
     */
    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by_user_id');
    }
}
