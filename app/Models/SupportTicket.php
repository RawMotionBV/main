<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_round_id',
        'assigned_admin_user_id',
        'type',
        'category',
        'priority',
        'status',
        'game_area',
        'subject',
        'message',
        'last_player_message_at',
        'last_admin_update_at',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_player_message_at' => 'datetime',
            'last_admin_update_at' => 'datetime',
            'resolved_at' => 'datetime',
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
     * @return BelongsTo<GameRound, $this>
     */
    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_admin_user_id');
    }

    /**
     * @return HasMany<SupportTicketUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(SupportTicketUpdate::class)->latest();
    }
}
