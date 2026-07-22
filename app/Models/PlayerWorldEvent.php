<?php

namespace App\Models;

use App\Enums\PlayerWorldEventStatus;
use App\Enums\WorldEventType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerWorldEvent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'world_event_id',
        'title',
        'description',
        'event_type',
        'status',
        'effect',
        'choice_key',
        'delivered_at',
        'expires_at',
        'read_at',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_type' => WorldEventType::class,
            'status' => PlayerWorldEventStatus::class,
            'effect' => 'array',
            'delivered_at' => 'datetime',
            'expires_at' => 'datetime',
            'read_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function worldEvent(): BelongsTo
    {
        return $this->belongsTo(WorldEvent::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActiveForEffects(Builder $query): Builder
    {
        return $query
            ->where('status', PlayerWorldEventStatus::Active)
            ->where(function (Builder $inner): void {
                $inner->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function isAwaitingChoice(): bool
    {
        return $this->status === PlayerWorldEventStatus::Active
            && $this->worldEvent?->requires_choice
            && $this->choice_key === null;
    }
}
