# Universal game task manager (v1)

Galactic Commander uses **one backend queue engine** for timed gameplay actions. Rows live in `timed_queue_items` (`App\Models\TimedQueueItem`). Domain effects (research unlocks, building placement, ship commissioning) are **not** embedded in the engine—they run through **task handlers**.

## Layers

| Layer | Responsibility |
|-------|----------------|
| **`GameTaskManager`** | Public façade: `syncForUser()`, `processAllDue()`, `presentPanel()`, season purge helper |
| **`TimedQueueService`** | Generic engine: enqueue, cancel, locking, ordering, completion loop, resource snapshot/refund |
| **`GameTaskHandlerRegistry`** | Maps `TimedQueueType` → handler |
| **`GameTaskHandler` implementations** | `canActivate()`, `complete()`, audit messages |
| **Feature services** | Enqueue validation (`PlanetBuildingQueueService`, controllers, catalog) |

## Task groups

`App\Enums\GameTaskGroup` groups queues for rules and UI:

- `research_queue` → `TimedQueueType::Research` (owner: player + active `game_round_id`)
- `building_queue` → `TimedQueueType::Building` (owner: planet via `meta.planet_scope`)
- `shipyard_queue` → `TimedQueueType::Shipyard` (owner: player)
- `combat` / `system` — reserved; combat still uses `battles` + `battles:resolve-due` until migrated

## Lifecycle

Statuses on `timed_queue_items`: `queued` → `active` → `completed` | `cancelled`.

- **Enqueue**: resources deducted; `cost_snapshot` + `duration_seconds` stored; first item in scope becomes `active`, rest `queued`.
- **Activation**: when active completes, next queued item promotes if handler `canActivate()` passes; otherwise full refund + cancel + event log.
- **Completion**: engine sets `completed_at`, handler `complete()` applies domain effects.

## Timing (hybrid v1)

1. **Scheduler / tick**: `game:tick` → `TimedQueueTickProcessor` → `GameTaskManager::processAllDue()`.
2. **Command**: `php artisan timed-queue:process-due`.
3. **Lazy catch-up**: `GameTaskManager::syncForUser()` on dashboard, research, buildings, shipyard pages.

All times are server `now()` on `started_at` / `completes_at`.

## Handlers (v1)

| Handler | Complete | Activate guard |
|---------|----------|----------------|
| `ResearchGameTaskHandler` | `ResearchEffectService` | Research prerequisites in season |
| `BuildingGameTaskHandler` | `BuildingQueueCompletionHandler` | `BuildingQueueActivationService` |
| `ShipyardGameTaskHandler` | Create `Ship` rows + fleet event | Always (v1) |

Register new types in `AppServiceProvider` → `GameTaskHandlerRegistry` singleton.

## UI contract

`App\Support\Tasks\GameTaskPresenter` builds panel DTOs: active row, queued rows, remaining time, progress, `task_group`, scope labels via `GameTaskScope`.

Feature presenters may add fields (e.g. research `started_at_label`, building slot labels).

## Season reset

`SeasonalPlayerResetService` cancels/deletes season-scoped queue rows. `GameTaskManager::purgeQueuesForRound()` is available for bulk delete by round. Definitions and the engine persist across seasons.

## Adding a new timed action

1. Add or reuse `TimedQueueType` (or future combat/system table with same handler pattern).
2. Implement `GameTaskHandler`.
3. Register in `AppServiceProvider`.
4. Enqueue through `TimedQueueService` (or a thin domain service)—**do not** add parallel timer loops in feature code.

See also: [TIMED_QUEUES.md](./TIMED_QUEUES.md).
