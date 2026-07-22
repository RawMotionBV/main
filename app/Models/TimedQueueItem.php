<?php

namespace App\Models;

use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimedQueueItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_round_id',
        'queue_type',
        'subject_key',
        'quantity',
        'status',
        'position',
        'cost_snapshot',
        'duration_seconds',
        'started_at',
        'completes_at',
        'completed_at',
        'cancelled_at',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'queue_type' => TimedQueueType::class,
            'status' => TimedQueueStatus::class,
            'quantity' => 'integer',
            'position' => 'integer',
            'cost_snapshot' => 'array',
            'duration_seconds' => 'integer',
            'started_at' => 'datetime',
            'completes_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    public function isDue(): bool
    {
        return $this->status === TimedQueueStatus::Active
            && $this->completes_at !== null
            && $this->completes_at->lte(now());
    }
}
