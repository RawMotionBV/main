<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllianceAuditLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'alliance_id',
        'game_round_id',
        'user_id',
        'action',
        'message',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function alliance(): BelongsTo
    {
        return $this->belongsTo(Alliance::class);
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
