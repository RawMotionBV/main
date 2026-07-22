<?php

namespace App\Services;

use App\Models\PlayerProfile;
use App\Models\User;
use Carbon\CarbonImmutable;

class DailyBriefingService
{
    /**
     * @return array{key: string, title: string, body: string}
     */
    public function forUser(User $user, ?PlayerProfile $profile = null): array
    {
        $profile ??= $user->playerProfile;
        $templates = config('galactic.daily_briefings', []);

        if ($templates === []) {
            return [
                'key' => 'default',
                'title' => __('Command briefing'),
                'body' => __('Maintain resources, keep the fleet ready, and advance one contract per visit.'),
            ];
        }

        $dayKey = now()->utc()->format('Y-m-d');
        $index = abs(crc32($user->id.'|'.$dayKey)) % count($templates);
        $template = $templates[$index];

        $sectorName = $profile?->currentSector?->name ?? __('your sector');
        $focus = $profile?->currentSector?->resource_focus->value ?? __('balanced');
        $faction = $profile?->faction_name ?? __('your command');

        $body = str_replace(
            [':sector', ':focus', ':faction'],
            [$sectorName, $focus, $faction],
            $template['body'],
        );

        return [
            'key' => $template['key'],
            'title' => $template['title'],
            'body' => $body,
        ];
    }
}
