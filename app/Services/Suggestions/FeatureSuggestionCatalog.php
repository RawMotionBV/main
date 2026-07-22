<?php

namespace App\Services\Suggestions;

final class FeatureSuggestionCatalog
{
    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return [
            'onboarding',
            'missions',
            'mines',
            'factions',
            'combat',
            'economy_balance',
            'quality_of_life',
            'ui_ux',
            'social',
            'support_help',
            'rounds_live_ops',
            'new_content',
        ];
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            'new',
            'under_review',
            'planned',
            'in_progress',
            'shipped',
            'declined',
            'duplicate',
        ];
    }

    /**
     * @return list<string>
     */
    public static function roadmapStatuses(): array
    {
        return ['planned', 'in_progress', 'shipped'];
    }

    /**
     * @return list<string>
     */
    public static function visibilities(): array
    {
        return ['public', 'hidden'];
    }
}
