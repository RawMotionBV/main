# Fleet support & interception

Allied **reinforcement** and **interception** missions use the same timed-queue / task-handler pattern as fleet strikes.

## Routes

| Route | Purpose |
|-------|---------|
| `GET /fleet-support` | Redirect to home planet support console |
| `GET /planets/{planet}/fleet-support` | Reinforcement / interception UI |
| `POST .../fleet-support/reinforcement` | Confirm reinforcement |
| `POST .../fleet-support/interception` | Confirm interception vs `fleet_strike_id` |

> Note: `/support` remains the **player help-ticket** module (`support.index`). Combat support lives under `/fleet-support`.

## Task types

- `FleetSupportTransit` — travel to allied world or intercept window; handler stations or applies interception.
- `FleetSupportReturn` — survivors return to idle at origin fleet.

## Combat integration

- **Reinforcement (stationed)** — merged into defender hull pool when `FleetStrikeCombatResolutionService` runs (before outcome math).
- **Interception** — on arrival, `FleetSupportInterceptionService` reduces attacker strike hulls and records meta on the strike; battle reports include `reinforcements` / `interceptions` in strike payload.

## Rules (v1)

- Alliance required for both mission types (same `AllianceMember` row, not left).
- Fleets on support or strike cannot start offensive/support actions until returned.
- Interception must arrive before strike combat queue `completes_at` (defense window).

Config: `config/galactic.php` → `war.fleet_support`.
