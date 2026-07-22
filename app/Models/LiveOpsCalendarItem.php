<?php

namespace App\Models;

use App\Enums\LiveOpsCalendarItemStatus;
use App\Enums\LiveOpsCalendarItemType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveOpsCalendarItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'type',
        'start_at',
        'end_at',
        'status',
        'description',
        'internal_notes',
        'is_internal',
        'game_round_id',
        'changelog_release_id',
        'message_campaign_id',
        'world_event_id',
        'created_by_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LiveOpsCalendarItemType::class,
            'status' => LiveOpsCalendarItemStatus::class,
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'is_internal' => 'boolean',
        ];
    }

    /**
     * Player-facing surfaces must use this scope (excludes staff-only items).
     *
     * @param  Builder<LiveOpsCalendarItem>  $query
     * @return Builder<LiveOpsCalendarItem>
     */
    public function scopeVisibleToPlayers(Builder $query): Builder
    {
        return $query
            ->where('is_internal', false)
            ->whereNotIn('status', [
                LiveOpsCalendarItemStatus::Draft->value,
                LiveOpsCalendarItemStatus::Cancelled->value,
            ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return BelongsTo<GameRound, $this>
     */
    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    /**
     * @return BelongsTo<ChangelogRelease, $this>
     */
    public function changelogRelease(): BelongsTo
    {
        return $this->belongsTo(ChangelogRelease::class);
    }

    /**
     * @return BelongsTo<MessageCampaign, $this>
     */
    public function messageCampaign(): BelongsTo
    {
        return $this->belongsTo(MessageCampaign::class);
    }

    /**
     * @return BelongsTo<WorldEvent, $this>
     */
    public function worldEvent(): BelongsTo
    {
        return $this->belongsTo(WorldEvent::class);
    }

    public function effectiveEndAt(): \Illuminate\Support\Carbon
    {
        return $this->end_at ?? $this->start_at;
    }
}
