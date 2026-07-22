<?php

namespace App\Models;

use App\Enums\BattleParticipantRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BattleParticipant extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'battle_id',
        'user_id',
        'role',
        'ships_committed',
        'attack_power',
        'defense_power',
        'loot_applied',
        'effective_power',
        'joined_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => BattleParticipantRole::class,
            'ships_committed' => 'integer',
            'attack_power' => 'integer',
            'defense_power' => 'integer',
            'loot_applied' => 'array',
            'effective_power' => 'integer',
            'joined_at' => 'datetime',
        ];
    }

    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
