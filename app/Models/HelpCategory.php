<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HelpCategory extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<HelpArticle, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(HelpArticle::class);
    }

    /**
     * @return HasMany<HelpArticle, $this>
     */
    public function publishedArticles(): HasMany
    {
        return $this->hasMany(HelpArticle::class)->where('status', 'published');
    }

    public static function generateSlug(string $name): string
    {
        return \Illuminate\Support\Str::slug($name);
    }
}
