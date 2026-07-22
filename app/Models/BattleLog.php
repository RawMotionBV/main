<?php

namespace App\Models;

use App\Enums\BattleWinnerSide;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BattleLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'battle_id',
        'game_round_id',
        'status',
        'winner_side',
        'attacker_power',
        'defender_power',
        'resolution_note',
        'summary_key',
        'battle_snapshots',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'winner_side' => BattleWinnerSide::class,
            'attacker_power' => 'integer',
            'defender_power' => 'integer',
            'battle_snapshots' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    /**
     * @return HasMany<BattleLogParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(BattleLogParticipant::class);
    }

    /**
     * @return HasMany<BattleLogFactor, $this>
     */
    public function factors(): HasMany
    {
        return $this->hasMany(BattleLogFactor::class);
    }

    /**
     * @return HasMany<BattleLogEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(BattleLogEvent::class)->orderBy('sequence');
    }

    public function isParticipant(User $user): bool
    {
        return $this->participants()->where('user_id', $user->id)->exists();
    }
}
