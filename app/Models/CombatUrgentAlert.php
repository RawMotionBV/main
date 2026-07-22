<?php

namespace App\Models;

use App\Enums\CombatAlertType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CombatUrgentAlert extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'battle_id',
        'combat_alert_type',
        'player_message_id',
        'dismissed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'combat_alert_type' => CombatAlertType::class,
            'dismissed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }

    public function playerMessage(): BelongsTo
    {
        return $this->belongsTo(PlayerMessage::class);
    }
}
