<?php

namespace App\Services\Economy;

use App\Models\PlayerResource;
use App\Support\ResourceMap;

class ResourceTelemetryService
{
    /**
     * @param  array{rates_per_hour: array<string, float>, caps: array<string, int>}  $production
     * @return list<array{
     *     key: string,
     *     label: string,
     *     icon: string,
     *     amount: int,
     *     cap: int,
     *     rate_per_hour: float,
     *     rate_label: string,
     *     percent_full: float,
     *     is_near_cap: bool,
     *     mod: string
     * }>
     */
    public function build(PlayerResource $resource, array $production): array
    {
        $labels = ResourceMap::labels();
        $icons = ResourceMap::icons();
        $rows = [];

        foreach (ResourceMap::fieldMap() as $resourceKey => $field) {
            $amount = (int) $resource->{$field};
            $cap = max(0, (int) ($production['caps'][$resourceKey] ?? 0));
            $ratePerHour = (float) ($production['rates_per_hour'][$resourceKey] ?? 0);
            $percentFull = $cap > 0 ? min(100, ($amount / $cap) * 100) : 0;

            $rows[] = [
                'key' => $resourceKey,
                'label' => __($labels[$resourceKey]),
                'icon' => $icons[$resourceKey],
                'amount' => $amount,
                'cap' => $cap,
                'rate_per_hour' => $ratePerHour,
                'rate_label' => sprintf('%s/h', number_format((int) round($ratePerHour))),
                'percent_full' => $percentFull,
                'is_near_cap' => $cap > 0 && $percentFull >= 90,
                'mod' => $resourceKey === ResourceMap::ELECTRICITY ? 'electricity' : '',
            ];
        }

        return $rows;
    }
}
