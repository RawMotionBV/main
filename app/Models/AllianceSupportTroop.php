<?php

namespace App\Models;

use App\Enums\AllianceSupportTroopStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllianceSupportTroop extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'alliance_id',
        'game_round_id',
        'from_user_id',
        'to_user_id',
        'troop_count',
        'status',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'troop_count' => 'integer',
            'status' => AllianceSupportTroopStatus::class,
        ];
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    public function alliance(): BelongsTo
    {
        return $this->belongsTo(Alliance::class);
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }
}
