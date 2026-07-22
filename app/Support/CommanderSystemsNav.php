<?php

namespace App\Support;

final class CommanderSystemsNav
{
    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     url: string,
     *     routes: list<string>,
     *     badge: int|null
     * }>
     */
    public static function items(int $unreadInboxCount = 0): array
    {
        return [
            [
                'key' => 'training',
                'label' => __('Training'),
                'url' => route('onboarding.guide'),
                'routes' => ['onboarding.guide'],
                'badge' => null,
            ],
            [
                'key' => 'changelog',
                'label' => __('What\'s new'),
                'url' => route('changelog'),
                'routes' => ['changelog', 'changelog.*'],
                'badge' => null,
            ],
            [
                'key' => 'inbox',
                'label' => __('Inbox'),
                'url' => route('inbox.index'),
                'routes' => ['inbox.*'],
                'badge' => $unreadInboxCount > 0 ? $unreadInboxCount : null,
            ],
            [
                'key' => 'help',
                'label' => __('Help center'),
                'url' => route('help.index'),
                'routes' => ['help.*'],
                'badge' => null,
            ],
            [
                'key' => 'support',
                'label' => __('Support'),
                'url' => route('support.index'),
                'routes' => ['support.*'],
                'badge' => null,
            ],
            [
                'key' => 'suggestions',
                'label' => __('Suggestions'),
                'url' => route('suggestions.index'),
                'routes' => ['suggestions.*', 'roadmap'],
                'badge' => null,
            ],
        ];
    }

    /**
     * @param  list<string>  $patterns
     */
    public static function isActive(array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (request()->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    }
}
