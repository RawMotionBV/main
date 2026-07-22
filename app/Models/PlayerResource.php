<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerResource extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_round_id',
        'iron',
        'iridium',
        'uranium',
        'sulfur',
        'gas',
        'electricity',
        'last_synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'game_round_id' => 'integer',
            'iron' => 'integer',
            'iridium' => 'integer',
            'uranium' => 'integer',
            'sulfur' => 'integer',
            'gas' => 'integer',
            'electricity' => 'integer',
            'last_synced_at' => 'datetime',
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
}
