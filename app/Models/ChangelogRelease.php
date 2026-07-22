<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ChangelogRelease extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'version_label',
        'slug',
        'release_date',
        'summary',
        'status',
        'published_at',
        'known_issues',
        'created_by_user_id',
        'body',
        'show_in_whats_new',
        'whats_new_summary',
        'whats_new_highlights',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'release_date' => 'date',
            'published_at' => 'datetime',
            'show_in_whats_new' => 'boolean',
            'whats_new_highlights' => 'array',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public static function generateSlug(string $versionLabel, string $title): string
    {
        $base = Str::slug($versionLabel !== '' ? $versionLabel : $title);

        return $base !== '' ? $base : 'release';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<ChangelogChangeItem, $this>
     */
    public function changeItems(): HasMany
    {
        return $this->hasMany(ChangelogChangeItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function acknowledgements(): HasMany
    {
        return $this->hasMany(WhatsNewAcknowledgement::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
