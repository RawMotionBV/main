# Timed queues (research & shipyard) — v1

## Overview

Commanders enqueue **research** and **shipyard** projects on per-type queues. Resources are charged at enqueue time; **cost and duration are snapshotted** on `timed_queue_items` so later balance edits do not affect in-flight work.

Each user has **one active slot per `queue_type`** (`research`, `shipyard`); additional items wait as `queued` and promote when the active item completes.

## Data model

| Table | Role |
|-------|------|
| `research_definitions` | Catalog: `cost_json`, `build_seconds`, prerequisites, `effect_json` |
| `ship_definitions` | Catalog: hull stats, `cost_json`, `build_seconds`, prerequisites |
| `timed_queue_items` | Per-user queue rows (generic) |

### `timed_queue_items` columns

- `user_id`, optional `game_round_id`
- `queue_type`: `research` \| `shipyard`
- `subject_key`: string ID of `research_definitions.id` or `ship_definitions.id`
- `quantity` (shipyard batch size; research uses `1`)
- `status`: `queued` \| `active` \| `completed` \| `cancelled`
- `position`, `cost_snapshot` (JSON), `duration_seconds`
- `started_at`, `completes_at`, `completed_at`, `cancelled_at`, `meta` (title, per-unit seconds, effect copy)

## Services

- **`GameTaskManager`** — universal façade: sync, process due, UI panels (see [GAME_TASK_MANAGER.md](./GAME_TASK_MANAGER.md))
- **`TimedQueueService`** — generic engine: enqueue, cancel, locking, ordering (handlers apply domain completion)
- **`ResearchEffectService`** — applies `effect_json` when research completes (event log + optional resource grants)
- **`TimedQueueCatalogService`** — player-facing eligibility (prerequisites, already researched)

## Resources & cancel

- **Enqueue**: deduct `cost_snapshot` immediately (transaction + row lock on `player_resources`).
- **Cancel queued**: 100% refund of snapshot costs.
- **Cancel active**: refund `%` from `GalacticSettings` key `queues.active_cancel_refund_percent` (default `0`).

## Completion

1. **Scheduler**: `timed-queue:process-due` every minute (`routes/console.php`).
2. **Lazy**: `TimedQueueService::syncForUser($user)` on dashboard (and queue pages).

On complete:

- **Research** → `ResearchEffectService` (uses effect copied into `meta` when possible).
- **Shipyard** → creates `ships` rows from snapshotted definition stats × `quantity`.

Duration at enqueue:

- Research: `build_seconds / balance.research_speed_multiplier`
- Shipyard: `build_seconds × quantity / balance.build_speed_multiplier`

## Player UI

| Route | Purpose |
|-------|---------|
| `GET /queues/research` | Research queue + catalog |
| `GET /queues/shipyard` | Shipyard queue + blueprints |
| Dashboard partial `dashboard/partials/active-timers` | Top 2 active timers across types |

## Admin

- **Balance dashboard** — queue definition counts + stuck timer count; link to stuck list.
- **`/admin/timed-queues`** — overdue `active` items; force complete or cancel with refund.

## Settings (`game_settings`)

- `queues.active_cancel_refund_percent` (integer, default 0)
- Existing `balance.research_speed_multiplier`, `balance.build_speed_multiplier` affect **new** enqueue durations only.

## File list

### Migrations & seeders

- `database/migrations/2026_07_21_200000_create_timed_queue_tables.php`
- `database/seeders/TimedQueueDefinitionSeeder.php`
- `database/seeders/DatabaseSeeder.php` (calls timed queue seeder)
- `database/seeders/GameSettingSeeder.php` (`queues.active_cancel_refund_percent`)

### Domain

- `app/Enums/TimedQueueType.php`
- `app/Enums/TimedQueueStatus.php`
- `app/Models/ResearchDefinition.php`
- `app/Models/ShipDefinition.php`
- `app/Models/TimedQueueItem.php`
- `app/Models/User.php` (`timedQueueItems()`)

### Services & commands

- `app/Services/Queues/TimedQueueService.php`
- `app/Services/Queues/ResearchEffectService.php`
- `app/Services/Queues/TimedQueueCatalogService.php`
- `app/Console/Commands/TimedQueueProcessDueCommand.php`

### HTTP

- `app/Http/Controllers/ResearchQueueController.php`
- `app/Http/Controllers/ShipyardQueueController.php`
- `app/Http/Controllers/Admin/TimedQueueAdminController.php`
- `app/Http/Controllers/DashboardController.php` (sync + active timers)
- `routes/web.php`
- `routes/admin.php`
- `routes/console.php`

### Views

- `resources/views/queues/research.blade.php`
- `resources/views/queues/shipyard.blade.php`
- `resources/views/queues/partials/panel.blade.php`
- `resources/views/dashboard/partials/active-timers.blade.php`
- `resources/views/components/queue-timer-card.blade.php`
- `resources/views/admin/timed-queues/index.blade.php`
- `resources/views/admin/balance/index.blade.php` (queue section)
- `resources/views/admin/partials/sidebar.blade.php`

### Balance

- `app/Services/AdminBalance/BalanceDashboardService.php`

### Tests

- `tests/Feature/TimedQueueTest.php`

## Operations

```bash
C:\xampp\php\php.exe artisan migrate
C:\xampp\php\php.exe artisan timed-queue:process-due
C:\xampp\php\php.exe artisan test --filter=TimedQueue
```

Ensure the Laravel scheduler runs `timed-queue:process-due` in production (same cron entry as `game:tick`).
