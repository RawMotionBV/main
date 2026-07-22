<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerRoundScoreEvent extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'player_round_score_id',
        'delta',
        'reason',
        'meta',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delta' => 'integer',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function playerRoundScore(): BelongsTo
    {
        return $this->belongsTo(PlayerRoundScore::class);
    }
}
