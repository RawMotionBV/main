<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeatureSuggestion extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'summary',
        'description',
        'category',
        'status',
        'vote_count',
        'duplicate_of_id',
        'visibility',
        'admin_priority',
        'admin_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vote_count' => 'integer',
            'admin_priority' => 'integer',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePlayerVisible(Builder $query): Builder
    {
        return $query
            ->where('visibility', 'public')
            ->whereNotIn('status', ['duplicate']);
    }

    public function acceptsVotes(): bool
    {
        return $this->visibility === 'public'
            && ! in_array($this->status, ['declined', 'duplicate'], true);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<FeatureSuggestion, $this>
     */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id');
    }

    /**
     * @return HasMany<FeatureSuggestionVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(FeatureSuggestionVote::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
