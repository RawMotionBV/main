<?php

namespace App\Services\Balance;

use App\Models\GameBalanceSetting;
use App\Support\ResourceMap;
use Illuminate\Support\Facades\Cache;

class GameBalanceService
{
    private const CACHE_KEY = 'game_balance_settings.all';

    /**
     * @param  mixed  $default
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (! array_key_exists($key, $all)) {
            return $default;
        }

        $stored = $all[$key];

        return is_array($stored) && array_key_exists('v', $stored) ? $stored['v'] : $stored;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function (): array {
            return GameBalanceSetting::query()
                ->pluck('value', 'key')
                ->all();
        });
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  array<string, mixed>  $value
     */
    public function set(string $key, array $value, ?int $updatedBy = null): GameBalanceSetting
    {
        $setting = GameBalanceSetting::query()->firstOrNew(['key' => $key]);
        $setting->value = $value;
        $setting->version = ($setting->version ?? 0) + 1;
        if ($updatedBy !== null) {
            $setting->updated_by = $updatedBy;
        }
        $setting->save();

        $this->forgetCache();

        return $setting;
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public function snapshotKeys(array $keys): array
    {
        $snapshot = [];
        foreach ($keys as $key) {
            $snapshot[$key] = $this->get($key);
        }

        return $snapshot;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultCatalog(): array
    {
        return [
            'combat.attack_duration_minutes' => 240,
            'combat.defense_window_minutes' => 120,
            'combat.defense_stop_threshold_ratio' => 1.0,
            'combat.loot_power_ratio_denominator' => 1.25,
            'loot.enabled_resources' => ResourceMap::keys(),
            'loot.max_percent_per_resource' => 25,
            'loot.min_winner_margin' => 0.08,
            'economy.starting_electricity' => 500,
            'economy.planet_base_rates_per_hour' => [
                'iron' => 120,
                'iridium' => 75,
                'uranium' => 40,
                'sulfur' => 35,
                'gas' => 60,
                'electricity' => 240,
            ],
            'economy.planet_base_caps' => [
                'iron' => 2500,
                'iridium' => 1500,
                'uranium' => 800,
                'sulfur' => 800,
                'gas' => 1200,
                'electricity' => 5000,
            ],
            'market.spread_percent' => 10,
            'market.enabled_resources' => ResourceMap::keys(),
            'market.base_values' => [
                'iron' => 2.0,
                'iridium' => 4.0,
                'uranium' => 5.0,
                'sulfur' => 3.0,
                'gas' => 3.0,
                'electricity' => 1.0,
            ],
            'planet_slot_defaults' => [
                'unlocked' => 4,
                'locked' => 2,
            ],
        ];
    }

    public function ensureDefaults(): void
    {
        foreach ($this->defaultCatalog() as $key => $value) {
            GameBalanceSetting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => ['v' => $value], 'version' => 1],
            );
        }

        $this->forgetCache();
    }
}
