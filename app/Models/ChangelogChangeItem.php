<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChangelogChangeItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'changelog_release_id',
        'category',
        'title',
        'body',
        'sort_order',
        'feature_suggestion_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ChangelogRelease, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(ChangelogRelease::class, 'changelog_release_id');
    }

    /**
     * @return BelongsTo<FeatureSuggestion, $this>
     */
    public function featureSuggestion(): BelongsTo
    {
        return $this->belongsTo(FeatureSuggestion::class);
    }
}
