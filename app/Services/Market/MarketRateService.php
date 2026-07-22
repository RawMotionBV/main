<?php

namespace App\Services\Market;

use App\Services\Balance\GameBalanceService;
use App\Support\ResourceMap;
use Illuminate\Validation\ValidationException;

class MarketRateService
{
    public function __construct(
        private GameBalanceService $gameBalance,
    ) {}

    /**
     * @return list<string>
     */
    public function resources(): array
    {
        $enabled = $this->gameBalance->get('market.enabled_resources', ResourceMap::keys());
        $canonical = [];

        foreach (is_array($enabled) ? $enabled : [] as $resource) {
            if (! is_string($resource)) {
                continue;
            }
            $key = ResourceMap::resolveKey($resource);
            if ($key !== null && ! in_array($key, $canonical, true)) {
                $canonical[] = $key;
            }
        }

        return $canonical !== [] ? $canonical : ResourceMap::keys();
    }

    /**
     * @return array<string, float>
     */
    public function baseValues(): array
    {
        $defaults = [
            ResourceMap::IRON => 2.0,
            ResourceMap::IRIDIUM => 4.0,
            ResourceMap::URANIUM => 5.0,
            ResourceMap::SULFUR => 3.5,
            ResourceMap::GAS => 3.0,
            ResourceMap::ELECTRICITY => 1.0,
        ];

        $values = $this->gameBalance->get('market.base_values', $defaults);

        if (! is_array($values)) {
            return $defaults;
        }

        $normalized = [];
        foreach (ResourceMap::keys() as $resource) {
            $legacy = ResourceMap::legacyKeyMap();
            $fallback = $defaults[$resource];
            $stored = $values[$resource]
                ?? $values[array_search($resource, $legacy, true) ?: ''] ?? null
                ?? $fallback;
            $normalized[$resource] = max(0.0001, (float) $stored);
        }

        return $normalized;
    }

    public function spreadPercent(): float
    {
        return max(0.0, (float) $this->gameBalance->get('market.spread_percent', 10));
    }

    /**
     * @return array<string, mixed>
     */
    public function preview(string $soldResource, int $soldAmount, string $receivedResource): array
    {
        $soldResource = ResourceMap::resolveKey($soldResource) ?? $soldResource;
        $receivedResource = ResourceMap::resolveKey($receivedResource) ?? $receivedResource;

        $this->assertTradablePair($soldResource, $receivedResource);

        if ($soldAmount <= 0) {
            throw ValidationException::withMessages([
                'sold_amount' => __('Trade amount must be at least 1.'),
            ]);
        }

        $baseValues = $this->baseValues();
        $spreadPercent = $this->spreadPercent();
        $sellMultiplier = max(0.0, 1 - ($spreadPercent / 200));
        $buyMultiplier = 1 + ($spreadPercent / 200);

        $sellUnitValue = $baseValues[$soldResource] * $sellMultiplier;
        $buyUnitValue = $baseValues[$receivedResource] * $buyMultiplier;
        $receivedAmount = (int) floor(($soldAmount * $sellUnitValue) / $buyUnitValue);

        return [
            'sold_resource' => $soldResource,
            'sold_amount' => $soldAmount,
            'received_resource' => $receivedResource,
            'received_amount' => $receivedAmount,
            'spread_percent' => $spreadPercent,
            'sell_unit_value' => round($sellUnitValue, 6),
            'buy_unit_value' => round($buyUnitValue, 6),
            'effective_rate' => round($buyUnitValue > 0 ? $sellUnitValue / $buyUnitValue : 0, 6),
            'base_values' => $baseValues,
        ];
    }

    public function assertTradablePair(string $soldResource, string $receivedResource): void
    {
        $soldResource = ResourceMap::resolveKey($soldResource) ?? $soldResource;
        $receivedResource = ResourceMap::resolveKey($receivedResource) ?? $receivedResource;

        if ($soldResource === $receivedResource) {
            throw ValidationException::withMessages([
                'received_resource' => __('You cannot trade a resource for itself.'),
            ]);
        }

        $enabled = $this->resources();

        foreach (['sold_resource' => $soldResource, 'received_resource' => $receivedResource] as $field => $resource) {
            if (! in_array($resource, $enabled, true)) {
                throw ValidationException::withMessages([
                    $field => __('This resource is not tradable right now.'),
                ]);
            }
        }
    }
}