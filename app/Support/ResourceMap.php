<?php

namespace App\Support;

final class ResourceMap
{
    public const IRON = 'iron';

    public const IRIDIUM = 'iridium';

    public const URANIUM = 'uranium';

    public const SULFUR = 'sulfur';

    public const GAS = 'gas';

    public const ELECTRICITY = 'electricity';

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return [
            self::IRON,
            self::IRIDIUM,
            self::URANIUM,
            self::SULFUR,
            self::GAS,
            self::ELECTRICITY,
        ];
    }

    /**
     * Maps deprecated keys from older content to canonical keys.
     *
     * @return array<string, string>
     */
    public static function legacyKeyMap(): array
    {
        return [
            'credits' => self::ELECTRICITY,
            'credit' => self::ELECTRICITY,
            'crystal' => self::IRIDIUM,
            'crystals' => self::IRIDIUM,
            'metal' => self::IRON,
            'energy' => self::ELECTRICITY,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::IRON => 'Iron',
            self::IRIDIUM => 'Iridium',
            self::URANIUM => 'Uranium',
            self::SULFUR => 'Sulfur',
            self::GAS => 'Gas',
            self::ELECTRICITY => 'Electricity',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function abbreviations(): array
    {
        return [
            self::IRON => 'Fe',
            self::IRIDIUM => 'Ir',
            self::URANIUM => 'U',
            self::SULFUR => 'S',
            self::GAS => 'Gas',
            self::ELECTRICITY => 'Elec',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function icons(): array
    {
        return [
            self::IRON => '◆',
            self::IRIDIUM => '◇',
            self::URANIUM => '☢',
            self::SULFUR => '▲',
            self::GAS => '○',
            self::ELECTRICITY => '⚡',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function fieldMap(): array
    {
        $map = [];
        foreach (self::keys() as $key) {
            $map[$key] = $key;
        }

        return $map;
    }

    public static function label(string $key): string
    {
        return self::labels()[$key] ?? $key;
    }

    public static function resolveKey(string $rawKey): ?string
    {
        $normalized = strtolower(trim($rawKey));

        if (in_array($normalized, self::keys(), true)) {
            return $normalized;
        }

        return self::legacyKeyMap()[$normalized] ?? null;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, int>
     */
    public static function normalizeAmounts(array $raw): array
    {
        $raw = self::stripRedundantLegacyKeys($raw);
        $amounts = array_fill_keys(self::keys(), 0);

        foreach ($raw as $resourceKey => $amount) {
            if (! is_numeric($amount)) {
                continue;
            }

            $canonical = self::resolveKey((string) $resourceKey);
            if ($canonical === null) {
                continue;
            }

            $amounts[$canonical] += max(0, (int) $amount);
        }

        return $amounts;
    }

    /**
     * Canonical amounts plus deprecated alias keys (credits, crystal, …) for UI and legacy callers.
     *
     * @param  array<string, int>  $amounts
     * @return array<string, int>
     */
    public static function withLegacyAliases(array $amounts): array
    {
        $amounts = self::normalizeAmounts($amounts);

        foreach (self::legacyKeyMap() as $legacy => $canonical) {
            if (! array_key_exists($legacy, $amounts)) {
                $amounts[$legacy] = $amounts[$canonical] ?? 0;
            }
        }

        return $amounts;
    }

    public static function amount(array $amounts, string $key): int
    {
        $canonical = self::resolveKey($key);

        if ($canonical !== null && array_key_exists($canonical, $amounts)) {
            return (int) $amounts[$canonical];
        }

        return (int) ($amounts[$key] ?? 0);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private static function stripRedundantLegacyKeys(array $raw): array
    {
        foreach (self::legacyKeyMap() as $legacy => $canonical) {
            if (array_key_exists($legacy, $raw) && array_key_exists($canonical, $raw)) {
                unset($raw[$legacy]);
            }
        }

        return $raw;
    }

    /**
     * @param  array<string, int>  $amounts
     * @return array<string, int>
     */
    public static function nonZeroAmounts(array $amounts): array
    {
        return array_filter(
            self::normalizeAmounts($amounts),
            fn (int $value): bool => $value > 0
        );
    }
}
