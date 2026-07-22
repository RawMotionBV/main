# Shipyard & fleet production (v1)

Planet-scoped ship production uses the **universal game task manager** (`TimedQueueType::Shipyard`, `GameTaskGroup::ShipyardQueue`, `ShipyardGameTaskHandler`).

## Ownership

Each assigned planet has its own queue scope: `meta.planet_scope = assignment:{round_planet_assignment_id}` plus `planet_id` and `game_round_id`. One **active** production slot per planet; additional orders are **queued** FIFO by `position`.

## Enqueue

`PlanetShipyardQueueService::enqueueProduction()` validates season unlocks, research prerequisites, and resources, then calls `TimedQueueService::enqueueShipyard()` with scope meta and stat snapshots.

## Batch quantity

One queue row per order with `quantity` 1–99. Duration = scaled `(per_hull_seconds × quantity)`. Costs = unit costs × quantity, stored in `cost_snapshot`. Completion creates that many `Ship` rows for the commander.

## UI

- **Page:** `GET /planets/{planet}/shipyard` (shortcut `GET /shipyard` → primary assigned planet)
- **Panel:** `x-shipyard-production-queue-panel`
- **Dashboard:** `ShipyardQueuePresenterService::dashboardSummary()` (active timer only)

## Season reset

Archived round: shipyard `timed_queue_items` for that `game_round_id` are deleted; player ships reset via `SeasonalPlayerResetService` (unchanged).

See [GAME_TASK_MANAGER.md](./GAME_TASK_MANAGER.md).
