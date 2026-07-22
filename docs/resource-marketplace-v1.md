# Resource Marketplace v1

## Inspected Baseline

- `player_resources` is the current source of truth for player-held `credits`, `iron`, `crystal`, and `gas`.
- `GameBalanceService` and `game_balance_settings` already provide cached, versioned, admin-editable balance values stored as JSON payloads.
- Admin navigation and permissions are wired through `routes/admin.php`, `AdminPermission`, `RolesAndPermissionsSeeder`, and `resources/views/admin/partials/sidebar.blade.php`.
- The codebase already contained `App\Services\Economy\ResourceProductionService` and `App\Services\Economy\ResourceLedgerService`; marketplace v1 hooks into that subsystem and extends the ledger service with a `sync()` entrypoint for trade prep.
- The codebase did not have a general storage-cap system, so v1 introduces market-specific resource caps via `game_balance_settings`.

## Chosen Architecture

### Market model

Marketplace v1 is a system-managed exchange. There are no player listings, no order book, and no per-planet or alliance modifiers.

Rates are derived from `game_balance_settings`:

- `market.base_values`
- `market.spread_percent`
- `market.enabled_resources`

Receive-side clamping uses the existing economy cap pipeline from `ResourceProductionService`, which in turn resolves caps from `economy.planet_base_caps` plus any building modifiers.

This keeps market configuration inside the existing balance-settings stack instead of introducing a separate `market_exchange_rates` table.

### Pricing

Each resource has an admin-defined base unit value. Quotes apply a fixed spread:

- `sell_unit_value = base_value(from) * (1 - spread_percent / 200)`
- `buy_unit_value = base_value(to) * (1 + spread_percent / 200)`
- `received_amount = floor((sold_amount * sell_unit_value) / buy_unit_value)`

The spread is the only fee in v1. There is no extra tax line item.

### Trade execution flow

Player flow:

1. Open `/market`
2. Choose sold resource, amount, and receive resource
3. Preview server-calculated quote
4. Confirm trade

Server flow in `MarketTradeService::execute()`:

1. Recalculate the preview server-side
2. Start a DB transaction
3. `ResourceLedgerService::sync($user)` delegates to `ResourceProductionService` so trade execution uses the same sync/cap baseline as the rest of the economy
4. Lock the player's resource row with `lockForUpdate()`
5. Reject if source balance is insufficient
6. Clamp the quoted receive amount to the player's current storage cap from `ResourceProductionService::telemetryForUser()`
7. Reject if the clamped receive amount is `0`
8. Deduct sold resource
9. Add received resource
10. Insert `market_transactions` log row with the rate snapshot used

### Anti-exploit rules

- Same-resource trades are blocked
- Only enabled resources can be traded
- All validation is server-side
- Negative balances are never written
- Spread prevents immediate buy/sell arbitrage loops
- Rate changes do not create a zero-spread loophole because both buy and sell calculations always include the spread

### Logging

Every confirmed trade is written to `market_transactions` with:

- `user_id`
- `game_round_id`
- `sold_resource`
- `sold_amount`
- `received_resource`
- `received_amount`
- `rate_snapshot_json`
- `created_at`

The snapshot stores the derived quote inputs used at execution time, including spread, base values, quoted receive amount, applied receive amount, and storage caps.

### Admin surface

`/admin/market` adds:

- spread-percent editing
- per-resource base-value editing
- per-resource enabled toggles
- derived exchange-rate table
- paginated transaction log

Access is protected by `admin.market.manage`.

### Player surface

`/market` adds:

- current resource balances
- trade preview form
- confirm action
- recent trade history

## File List

- `app/Http/Controllers/Admin/MarketAdminController.php`
- `app/Http/Controllers/MarketController.php`
- `app/Models/MarketTransaction.php`
- `app/Models/User.php`
- `app/Services/Balance/GameBalanceService.php`
- `app/Services/Economy/ResourceLedgerService.php`
- `app/Services/Market/MarketRateService.php`
- `app/Services/Market/MarketTradeService.php`
- `app/Services/PlayerSetupService.php`
- `app/Support/AdminPermission.php`
- `database/migrations/2026_07_21_210000_create_market_transactions_table.php`
- `database/seeders/RolesAndPermissionsSeeder.php`
- `docs/resource-marketplace-v1.md`
- `resources/views/admin/market/index.blade.php`
- `resources/views/admin/partials/sidebar.blade.php`
- `resources/views/components/commander-sidebar.blade.php`
- `resources/views/market/index.blade.php`
- `routes/admin.php`
- `routes/web.php`
- `tests/Pest.php`
- `tests/Feature/MarketTradeTest.php`
