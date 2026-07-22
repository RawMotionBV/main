<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerMessage extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'message_campaign_id',
        'related_support_ticket_id',
        'related_game_round_id',
        'battle_id',
        'battle_log_id',
        'category',
        'combat_alert_type',
        'title',
        'body',
        'is_urgent',
        'read_at',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_urgent' => 'boolean',
            'read_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<MessageCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MessageCampaign::class, 'message_campaign_id');
    }

    /**
     * @return BelongsTo<SupportTicket, $this>
     */
    public function supportTicket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'related_support_ticket_id');
    }

    /**
     * @return BelongsTo<GameRound, $this>
     */
    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class, 'related_game_round_id');
    }

    /**
     * @return BelongsTo<Battle, $this>
     */
    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }

    /**
     * @return BelongsTo<BattleLog, $this>
     */
    public function battleLog(): BelongsTo
    {
        return $this->belongsTo(BattleLog::class);
    }

    public function isBattleReport(): bool
    {
        return $this->category === 'battle_report';
    }
}
