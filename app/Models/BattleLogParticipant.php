<?php

namespace App\Models;

use App\Enums\BattleLogSide;
use App\Enums\BattleParticipantRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BattleLogParticipant extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'battle_log_id',
        'user_id',
        'side',
        'role',
        'ships_committed',
        'power_contribution',
        'effective_power',
        'point_delta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'side' => BattleLogSide::class,
            'role' => BattleParticipantRole::class,
            'ships_committed' => 'integer',
            'power_contribution' => 'integer',
            'effective_power' => 'integer',
            'point_delta' => 'integer',
        ];
    }

    public function battleLog(): BelongsTo
    {
        return $this->belongsTo(BattleLog::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
