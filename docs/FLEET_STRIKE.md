# Fleet strike (attack v1)

Planet-scoped offensive loop: pick a **fleet**, pick a **season target**, preview travel, confirm launch. Transit is a `TimedQueueType::FleetStrike` task; combat opens a **pending war battle** on arrival (resolution stays in `War\BattleService`).

## Player UI

| Route | Purpose |
|-------|---------|
| `GET /attack` | Redirect to home planet strike console |
| `GET /planets/{planet}/attack` | Fleet cards, target list, preview, active operations |
| `POST /planets/{planet}/attack` | Confirmed launch (`confirm_launch` required) |

## Backend

- **`fleet_strikes`** — authoritative strike record (ships JSON, timing, status, optional `battle_id`).
- **`FleetStrikeSchedulingService`** — validation, preview, deploy idle fleet hulls (`ShipStatus::Deployed`), enqueue queue item.
- **`FleetStrikeGameTaskHandler`** — on transit complete → `BattleService::createAttackFromFleetStrike()`.
- **`AttackTargetCatalogService`** — valid colonies; blocks self, inactive worlds, same-alliance defenders.

## Status flow

`in_transit` → transit task completes → `engagement_ready` + combat timer → `resolving` → `resolved` → return timer → `returning` → `returned`.

Combat and return legs use `TimedQueueType::FleetStrikeCombat` and `FleetStrikeReturn` handlers (see `FleetStrikeCombatResolutionService`).

## Extension points

- Multi-fleet strikes: extend scheduling to accept a collection of fleet IDs; UI already documents single-fleet v1.
- Post-battle return: second timed task or battle resolution hook to set `returned` and restore `ShipStatus::Idle`.
