<?php

namespace App\Services\Balance;

use App\Models\GameRound;
use App\Models\User;
use App\Services\Economy\ResourceLedgerService;
use App\Support\GalacticSettings;
use App\Support\ResourceMap;

final class LootFormulaService
{
    public function __construct(
        private ResourceLedgerService $ledger,
    ) {}

    /**
     * Fleet-strike loot transfer using live or snapshot balance settings.
     *
     * @param  array<string, mixed>|null  $settings  balance key => value
     * @return array<string, int>
     */
    public function fleetStrikeLoot(
        User $attacker,
        User $defender,
        GameRound $round,
        ?array $settings = null,
        ?array $amountsOverride = null,
    ): array {
        $amounts = $amountsOverride ?? $this->computeFleetStrikeLootAmounts($defender, $round, $settings);

        if ($amounts === []) {
            return [];
        }

        $this->ledger->deduct($defender, $round, $amounts);
        $this->ledger->credit($attacker, $round, $amounts);

        return $amounts;
    }

    /**
     * @param  array<string, mixed>|null  $settings
     * @return array<string, int>
     */
    public function computeFleetStrikeLootAmounts(User $defender, GameRound $round, ?array $settings = null): array
    {
        $percent = (float) $this->setting('war.fleet_strike.loot_wallet_percent', $settings, 0.05);
        /** @var array<string, int> $caps */
        $caps = $this->setting('war.fleet_strike.loot_caps', $settings, []);

        if (! (bool) $this->setting('war.fleet_strike.loot_enabled', $settings, true)) {
            return [];
        }

        $defenderWallet = $this->ledger->sync($defender, $round);
        $amounts = [];

        foreach (ResourceMap::fieldMap() as $resourceKey => $field) {
            $available = (int) ($defenderWallet->{$field} ?? 0);
            $take = (int) floor($available * $percent);
            $cap = (int) ($caps[$resourceKey] ?? 0);
            if ($cap > 0) {
                $take = min($take, $cap);
            }
            if ($take > 0) {
                $amounts[$resourceKey] = $take;
            }
        }

        return $amounts;
    }

    /**
     * @param  array<string, mixed>|null  $settings
     */
    private function setting(string $key, ?array $settings, mixed $default): mixed
    {
        if (is_array($settings) && array_key_exists($key, $settings)) {
            return $settings[$key];
        }

        return GalacticSettings::get($key, $default);
    }
}
