<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BattleLogFactor extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'battle_log_id',
        'factor_key',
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

    public function battleLog(): BelongsTo
    {
        return $this->belongsTo(BattleLog::class);
    }
}
