<?php

namespace App\Services\Changelog;

final class ChangelogCatalog
{
    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return ['draft', 'published'];
    }

    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return [
            'added',
            'changed',
            'fixed',
            'balance',
            'performance',
            'removed',
            'known_issue',
        ];
    }

    public static function categoryLabel(string $category): string
    {
        return match ($category) {
            'added' => __('Added'),
            'changed' => __('Changed'),
            'fixed' => __('Fixed'),
            'balance' => __('Balance'),
            'performance' => __('Performance'),
            'removed' => __('Removed'),
            'known_issue' => __('Known issue'),
            default => ucfirst(str_replace('_', ' ', $category)),
        };
    }
}
