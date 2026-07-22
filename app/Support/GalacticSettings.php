<?php

namespace App\Support;

use App\Services\Balance\BalanceCatalog;
use App\Services\Balance\GameBalanceService;
use App\Models\GameSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class GalacticSettings
{
    /**
     * Resolve a dotted galactic config key (e.g. missions.max_active_runs).
     * Order: cataloged balance DB → legacy game_settings → config/galactic.php.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $catalog = app(BalanceCatalog::class);
        if ($catalog->has($key)) {
            return app(GameBalanceService::class)->get($key, $default);
        }

        $stored = static::all()[$key] ?? null;

        if ($stored !== null) {
            return is_array($stored) && array_key_exists('v', $stored)
                ? $stored['v']
                : $stored;
        }

        $fromConfig = config('galactic.'.$key, $default);

        return $fromConfig ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return Cache::remember('galactic_settings', 60, function () {
            if (! Schema::hasTable('game_settings')) {
                return [];
            }

            $out = [];
            foreach (GameSetting::query()->get() as $setting) {
                $out[$setting->key] = $setting->value;
            }

            return $out;
        });
    }

    public static function forgetCache(): void
    {
        Cache::forget('galactic_settings');
        app(GameBalanceService::class)->forgetCache();
    }

    public static function set(string $key, mixed $value, string $valueType = 'integer'): void
    {
        if (app(BalanceCatalog::class)->has($key)) {
            app(GameBalanceService::class)->set($key, ['v' => $value]);

            return;
        }

        GameSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => ['v' => $value],
                'value_type' => $valueType,
                'group' => explode('.', $key)[0] ?? 'general',
                'label' => $key,
            ]
        );
        static::forgetCache();
    }
}
