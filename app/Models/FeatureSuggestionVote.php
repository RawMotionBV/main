<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureSuggestionVote extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'feature_suggestion_id',
        'user_id',
    ];

    /**
     * @return BelongsTo<FeatureSuggestion, $this>
     */
    public function featureSuggestion(): BelongsTo
    {
        return $this->belongsTo(FeatureSuggestion::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
