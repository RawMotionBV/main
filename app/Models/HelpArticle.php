<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpArticle extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'help_category_id',
        'title',
        'slug',
        'excerpt',
        'body',
        'status',
        'sort_order',
        'view_count',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'view_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<HelpCategory, $this>
     */
    public function helpCategory(): BelongsTo
    {
        return $this->belongsTo(HelpCategory::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public static function generateSlug(string $title): string
    {
        return \Illuminate\Support\Str::slug($title);
    }

    public function incrementViews(): void
    {
        $this->increment('view_count');
    }
}
