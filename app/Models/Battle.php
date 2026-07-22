<?php

namespace App\Models;

use App\Enums\BattleStatus;
use App\Enums\BattleWinnerSide;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Battle extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'game_round_id',
        'primary_defender_user_id',
        'created_by_user_id',
        'attacker_user_id',
        'defender_user_id',
        'sector_id',
        'status',
        'winner_side',
        'attacker_power',
        'defender_power',
        'resolution_note',
        'launched_at',
        'defense_deadline_at',
        'resolves_at',
        'balance_snapshot',
        'winner_user_id',
        'resolution_summary',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BattleStatus::class,
            'winner_side' => BattleWinnerSide::class,
            'attacker_power' => 'integer',
            'defender_power' => 'integer',
            'launched_at' => 'datetime',
            'defense_deadline_at' => 'datetime',
            'resolves_at' => 'datetime',
            'balance_snapshot' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    public function primaryDefender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'primary_defender_user_id');
    }

    public function attacker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attacker_user_id');
    }

    public function defender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'defender_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_user_id');
    }

    /**
     * @return HasMany<BattleParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(BattleParticipant::class);
    }

    /**
     * @return HasOne<BattleLog, $this>
     */
    public function battleLog(): HasOne
    {
        return $this->hasOne(BattleLog::class);
    }

    public function isPending(): bool
    {
        return $this->status === BattleStatus::Pending;
    }

    public function snapshotValue(string $key, mixed $default = null): mixed
    {
        $snapshot = $this->balance_snapshot ?? [];

        return $snapshot[$key] ?? $default;
    }
}
