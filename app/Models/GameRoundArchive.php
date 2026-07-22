<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameRoundArchive extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'game_round_id',
        'triggered_by_user_id',
        'archived_at',
        'report_finalized_at',
        'rewards_assigned_at',
        'summary',
        'reset_report',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
            'report_finalized_at' => 'datetime',
            'rewards_assigned_at' => 'datetime',
            'summary' => 'array',
            'reset_report' => 'array',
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
    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by_user_id');
    }

    /**
     * @return HasMany<SeasonRewardGrant, $this>
     */
    public function seasonRewardGrants(): HasMany
    {
        return $this->hasMany(SeasonRewardGrant::class, 'game_round_id', 'game_round_id');
    }
}
