<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlayerRoundScore extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'game_round_id',
        'user_id',
        'score',
        'points',
        'base_points',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'points' => 'integer',
            'base_points' => 'integer',
        ];
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<PlayerRoundScoreEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(PlayerRoundScoreEvent::class);
    }
}
