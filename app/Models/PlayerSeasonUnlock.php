<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerSeasonUnlock extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_round_id',
        'season_unlock_node_id',
        'unlocked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unlocked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(SeasonUnlockNode::class, 'season_unlock_node_id');
    }
}
