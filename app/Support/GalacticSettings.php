<?php

namespace App\Support;

use App\Models\GameSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class GalacticSettings
{
    /**
     * Resolve a dotted galactic config key (e.g. missions.max_active_runs).
     * Database overrides config/galactic.php when a row exists.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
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
    }

    public static function set(string $key, mixed $value, string $valueType = 'integer'): void
    {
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
