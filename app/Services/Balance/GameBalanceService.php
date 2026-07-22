<?php

namespace App\Services\Balance;

use App\Models\GameBalanceSetting;
use App\Models\GameBalanceSettingRevision;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class GameBalanceService
{
    private const CACHE_KEY = 'game_balance_settings.all';

    public function __construct(
        private readonly BalanceCatalog $catalog,
    ) {}

    /**
     * @param  mixed  $default
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $fieldDefault = $this->catalog->field($key)['default'] ?? $default;

        $all = $this->all();

        if (! array_key_exists($key, $all)) {
            return $fieldDefault ?? $default;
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
        if (! $this->catalog->has($key)) {
            throw ValidationException::withMessages([
                'settings' => __('Unknown balance key: :key', ['key' => $key]),
            ]);
        }

        $normalized = $this->normalizeValue($key, $value['v'] ?? $value);

        $setting = GameBalanceSetting::query()->firstOrNew(['key' => $key]);
        $previous = $setting->exists ? $setting->value : null;
        $nextVersion = ($setting->version ?? 0) + 1;

        $setting->value = ['v' => $normalized];
        $setting->version = $nextVersion;
        if ($updatedBy !== null) {
            $setting->updated_by = $updatedBy;
        }
        $setting->save();

        GameBalanceSettingRevision::query()->create([
            'key' => $key,
            'previous_value' => $previous,
            'new_value' => ['v' => $normalized],
            'version' => $nextVersion,
            'changed_by' => $updatedBy,
        ]);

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
    public function combatSnapshot(): array
    {
        return $this->snapshotKeys($this->catalog->combatSnapshotKeys());
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultCatalog(): array
    {
        return $this->catalog->defaultValues();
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

    /**
     * @return array<string, array<string, mixed>>
     */
    public function groupedValues(): array
    {
        $this->ensureDefaults();

        $groups = [];
        foreach ($this->catalog->definitions() as $key => $def) {
            $group = $def['group'];
            $groups[$group][$key] = [
                'value' => $this->get($key),
                'meta' => $def,
            ];
        }

        ksort($groups);

        return $groups;
    }

    /**
     * @param  array<string, mixed>|null  $overrides  keyed by balance key => value
     */
    public function getWithOverrides(string $key, ?array $overrides = null, mixed $default = null): mixed
    {
        if (is_array($overrides) && array_key_exists($key, $overrides)) {
            return $overrides[$key];
        }

        return $this->get($key, $default);
    }

    public function normalizeValue(string $key, mixed $raw): mixed
    {
        $def = $this->catalog->field($key);
        if ($def === null) {
            return $raw;
        }

        $value = match ($def['type']) {
            'integer' => (int) $raw,
            'float' => (float) $raw,
            'boolean' => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
            'json' => is_string($raw) ? json_decode($raw, true, 512, JSON_THROW_ON_ERROR) : (array) $raw,
            'string_list' => $this->normalizeStringList($raw),
            default => (string) $raw,
        };

        if (isset($def['min']) && is_numeric($value)) {
            $value = max($def['min'], $value);
        }
        if (isset($def['max']) && is_numeric($value)) {
            $value = min($def['max'], $value);
        }

        return $value;
    }

    private function normalizeStringList(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map('strval', $raw)));
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $raw))));
    }
}
