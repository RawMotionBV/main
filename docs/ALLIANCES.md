# Alliance system (Galactic Commander)

## Round phases

Each **game round** carries a `season_phase` on `GameRound`:

| Phase | Value | Player experience |
|-------|--------|-------------------|
| Pre-season | `pre_season` | Found alliances, pay €9.99 activation, join rosters (1 week by default) |
| Active season | `active` | Rosters locked at `active_season_start_at`; points from `player_round_scores` |

Timing is driven by `GameRoundSeasonPhaseService` (scheduler / on page load). `start_at` + `pre_season_weeks` → `active_season_start_at`; when active season begins, `membership_locked_at` is set.

`GameRound::registrationRound()` — round open for founding/joining (active round in pre-season, or next `scheduled` round).  
`GameRound::competitionRound()` — round in active season phase for live scoring.

## Alliances per round

- New `alliances` row each round (`game_round_id`), optionally same display name/tag on a new round.
- **Sector = planet** for v1 (`sector_id` on alliance).
- Max **20** members per alliance; **one** active membership per user per `game_round_id`.
- Activation: **999 cents (€9.99)** on `alliances.activation_*` and `alliance_round_activations` (v1: manual / admin mark paid, no PSP).

## Roles (DB vs UI)

| DB value | UI name (Galactic Commander) | Rank |
|----------|-------------------------------|------|
| `alliance_leader` | Supreme Commander | 3 |
| `fleet_commander` | Fleet Captain | 2 |
| `operative` | Operative | 1 |

Permissions: `App\Support\AlliancePermission` matrix. Checks: `App\Services\Alliances\AllianceAuthorizationService::can()`.

Hierarchy rules (enforced in `AllianceService::changeMemberRole` / `kickMember`):

- Higher rank manages **strictly lower** rank only (no peer demotion).
- Demoting the Supreme Commander requires explicit **transfer** (`role = alliance_leader` on another member); actor becomes Fleet Captain.
- Fleet Captains may adjust Operatives only.

## Points & leaderboards

- Member points: `player_round_scores.score` (labeled “points” in UI).
- Alliance total: **live SUM** of active members (`AllianceLeaderboardService`).
- Tie-break (alliances): points DESC → earliest member `joined_at` → alliance id.
- Tie-break (players): score DESC → `commander_name` / user name ASC (via join order in queries).

## Support troops v1

`alliance_support_troops` — pledge records; audited via `alliance_audit_logs`.

## Admin & audit

- Admin: `Admin\AllianceAdminController` — list by round, phase column, mark activation paid, adjust points.
- Alliance audit: `AllianceAudit` → `alliance_audit_logs` (joins, roles, payments, support).
- Staff actions also use `AdminAudit` where applicable.
