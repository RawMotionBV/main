<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageCampaign extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'created_by_user_id',
        'category',
        'title',
        'body',
        'audience_type',
        'audience_meta',
        'recipient_count',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience_meta' => 'array',
            'recipient_count' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<PlayerMessage, $this>
     */
    public function playerMessages(): HasMany
    {
        return $this->hasMany(PlayerMessage::class);
    }
}
