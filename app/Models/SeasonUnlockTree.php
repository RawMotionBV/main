<?php

namespace App\Models;

use App\Enums\SeasonUnlockTreeCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeasonUnlockTree extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'category',
        'description',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => SeasonUnlockTreeCategory::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<SeasonUnlockNode, $this>
     */
    public function nodes(): HasMany
    {
        return $this->hasMany(SeasonUnlockNode::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<SeasonUnlockNode, $this>
     */
    public function rootNodes(): HasMany
    {
        return $this->hasMany(SeasonUnlockNode::class)->whereNull('parent_id')->orderBy('sort_order');
    }
}
