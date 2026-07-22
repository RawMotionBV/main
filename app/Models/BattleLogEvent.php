<?php

namespace App\Models;

use App\Enums\BattleLogEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BattleLogEvent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'battle_log_id',
        'sequence',
        'event_type',
        'payload',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_type' => BattleLogEventType::class,
            'sequence' => 'integer',
            'payload' => 'array',
        ];
    }

    public function battleLog(): BelongsTo
    {
        return $this->belongsTo(BattleLog::class);
    }
}
