# Fleet management (v1)

## Model

- **`Ship`** — individual hull instances (combat-ready stats, repair state). `fleet_id` null = **planetary hangar** at `planet_id`.
- **`Fleet`** — named group per player, `planet_id`, optional `game_round_id`, optional `intended_role` (label for future attack/defense/support).

## Flow

1. **Shipyard completion** → creates ships with `planet_id`, `fleet_id = null` (hangar reserve).
2. **Fleet page** (`/planets/{planet}/fleets`) → hangar stacks + fleet cards; assign/release by class + quantity.
3. **Assignment** — transactional `lockForUpdate`; only **idle** hulls in hangar; sets `fleet_id`.
4. **Release** — clears `fleet_id`; hulls remain at same `planet_id`.

## Combat (future)

Battles can target a `Fleet` id and commit specific ships. v1 combat still uses aggregate counts across all owned ships; fleet organization does not break existing war flows.

## Season reset

All `Fleet` rows deleted with player ships; starter fleet recreated; hangar/fleet assignments do not carry over.
