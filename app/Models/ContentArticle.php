<?php

namespace App\Models;

use App\Enums\ContentArticleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ContentArticle extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'content_type',
        'category',
        'status',
        'published_at',
        'is_featured',
        'meta_title',
        'meta_description',
        'featured_image_path',
        'author_user_id',
        'changelog_release_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content_type' => ContentArticleType::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'changelog_release_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    /**
     * @param  Builder<ContentArticle>  $query
     * @return Builder<ContentArticle>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where(function (Builder $q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function isPublished(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }

        if ($this->published_at === null) {
            return true;
        }

        return $this->published_at->lte(now());
    }

    public static function generateSlug(string $title): string
    {
        return Str::slug($title);
    }

    public function renderedBody(): string
    {
        return Str::markdown($this->body);
    }

    public function featuredImageUrl(): ?string
    {
        if ($this->featured_image_path === null || $this->featured_image_path === '') {
            return null;
        }

        return Storage::disk('public')->url($this->featured_image_path);
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->title;
    }

    public function seoDescription(): ?string
    {
        if ($this->meta_description) {
            return $this->meta_description;
        }

        if ($this->excerpt) {
            return $this->excerpt;
        }

        return Str::limit(strip_tags($this->body), 160);
    }
}
