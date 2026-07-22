<?php

namespace App\Services\Economy;

use App\Services\Balance\GameBalanceService;
use App\Support\ResourceMap;

class ResourceBalanceCatalog
{
    public const RATES_KEY = 'economy.planet_base_rates_per_hour';

    public const CAPS_KEY = 'economy.planet_base_caps';

    public function __construct(
        private GameBalanceService $balance,
    ) {}

    /**
     * @return array<string, float>
     */
    public function baseRatesPerHour(): array
    {
        $stored = $this->balance->get(self::RATES_KEY, []);
        $defaults = [
            ResourceMap::IRON => 120.0,
            ResourceMap::IRIDIUM => 45.0,
            ResourceMap::URANIUM => 35.0,
            ResourceMap::SULFUR => 40.0,
            ResourceMap::GAS => 60.0,
            ResourceMap::ELECTRICITY => 90.0,
        ];

        return $this->normalizeNumericMap(is_array($stored) ? $stored : [], $defaults);
    }

    /**
     * @return array<string, int>
     */
    public function baseCaps(): array
    {
        $stored = $this->balance->get(self::CAPS_KEY, []);
        $defaults = [
            ResourceMap::IRON => 2500,
            ResourceMap::IRIDIUM => 1500,
            ResourceMap::URANIUM => 1200,
            ResourceMap::SULFUR => 1200,
            ResourceMap::GAS => 1200,
            ResourceMap::ELECTRICITY => 2000,
        ];

        return array_map(
            fn (float $value): int => (int) round($value),
            $this->normalizeNumericMap(is_array($stored) ? $stored : [], $defaults)
        );
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, float|int>  $defaults
     * @return array<string, float>
     */
    private function normalizeNumericMap(array $values, array $defaults): array
    {
        $normalized = [];

        foreach (ResourceMap::keys() as $key) {
            $legacy = ResourceMap::resolveKey($key) ?? $key;
            $normalized[$key] = max(0, (float) ($values[$key] ?? $values[$legacy] ?? $defaults[$key]));
        }

        return $normalized;
    }
}
