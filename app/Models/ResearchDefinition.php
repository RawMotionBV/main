<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ResearchDefinition extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'title',
        'description',
        'research_category_id',
        'cost_json',
        'build_seconds',
        'prerequisite_research_ids',
        'effect_json',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'research_category_id' => 'integer',
            'cost_json' => 'array',
            'build_seconds' => 'integer',
            'prerequisite_research_ids' => 'array',
            'effect_json' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getTitleAttribute(?string $value): string
    {
        if ($value !== null && $value !== '') {
            return $value;
        }

        return (string) ($this->attributes['name'] ?? $this->key ?? '');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ResearchCategory::class, 'research_category_id');
    }

    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(
            ResearchDefinition::class,
            'research_prerequisites',
            'research_id',
            'prerequisite_id',
        )->withTimestamps();
    }

    /**
     * Researches that require this one as a prerequisite (follow-ups).
     */
    public function unlocks(): BelongsToMany
    {
        return $this->belongsToMany(
            ResearchDefinition::class,
            'research_prerequisites',
            'prerequisite_id',
            'research_id',
        )->withTimestamps();
    }

    /**
     * @return list<int>
     */
    public function prerequisiteIds(): array
    {
        if ($this->relationLoaded('prerequisites')) {
            return $this->prerequisites->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $fromPivot = $this->prerequisites()->pluck('research_definitions.id')->map(fn ($id) => (int) $id)->all();
        if ($fromPivot !== []) {
            return $fromPivot;
        }

        $legacy = $this->prerequisite_research_ids ?? [];

        return array_values(array_map('intval', is_array($legacy) ? $legacy : []));
    }

    /**
     * @param  list<int>  $ids
     */
    public function syncPrerequisites(array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id) => $id > 0)));
        $this->prerequisites()->sync($ids);
        $this->forceFill(['prerequisite_research_ids' => $ids])->saveQuietly();
    }

    /**
     * @return array<string, int>
     */
    public function normalizedCosts(): array
    {
        return \App\Support\ResourceMap::normalizeAmounts($this->cost_json ?? []);
    }
}
