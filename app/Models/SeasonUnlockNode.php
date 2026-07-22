<?php

namespace App\Models;

use App\Enums\SeasonEntityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeasonUnlockNode extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'season_unlock_tree_id',
        'parent_id',
        'slug',
        'name',
        'description',
        'sort_order',
        'linked_entity_type',
        'linked_entity_id',
        'unlock_cost_json',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'linked_entity_type' => SeasonEntityType::class,
            'linked_entity_id' => 'integer',
            'unlock_cost_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function tree(): BelongsTo
    {
        return $this->belongsTo(SeasonUnlockTree::class, 'season_unlock_tree_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<SeasonUnlockNode, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }
}
