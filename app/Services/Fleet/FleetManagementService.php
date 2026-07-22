<?php

namespace App\Services\Fleet;

use App\Enums\FleetIntendedRole;
use App\Enums\FleetStrikeStatus;
use App\Enums\ShipStatus;
use App\Models\Fleet;
use App\Models\FleetStrike;
use App\Models\FleetSupportMission;
use App\Enums\FleetSupportMissionStatus;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\Ship;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FleetManagementService
{
    public function createFleet(User $user, Planet $planet, string $name, ?FleetIntendedRole $role = null): Fleet
    {
        $name = trim($name);
        if ($name === '') {
            throw ValidationException::withMessages(['name' => __('Fleet name is required.')]);
        }

        $roundId = GameRound::active()?->id;
        $sortOrder = (int) Fleet::query()
            ->where('user_id', $user->id)
            ->where('planet_id', $planet->id)
            ->when($roundId !== null, fn ($q) => $q->where('game_round_id', $roundId))
            ->max('sort_order');

        return Fleet::query()->create([
            'user_id' => $user->id,
            'game_round_id' => $roundId,
            'planet_id' => $planet->id,
            'name' => $name,
            'intended_role' => $role ?? FleetIntendedRole::General,
            'sort_order' => $sortOrder + 1,
        ]);
    }

    public function renameFleet(User $user, Fleet $fleet, string $name): Fleet
    {
        $this->assertFleetOwnership($user, $fleet);

        $name = trim($name);
        if ($name === '') {
            throw ValidationException::withMessages(['name' => __('Fleet name is required.')]);
        }

        $fleet->update(['name' => $name]);

        return $fleet->fresh();
    }

    public function assignShipsToFleet(User $user, Fleet $fleet, string $shipClass, int $quantity): int
    {
        $this->assertFleetOwnership($user, $fleet);
        $this->assertFleetNotOnStrike($fleet);
        $this->assertFleetNotOnSupportMission($fleet);
        $quantity = max(1, min(999, $quantity));

        return DB::transaction(function () use ($user, $fleet, $shipClass, $quantity): int {
            $candidates = Ship::query()
                ->where('user_id', $user->id)
                ->inHangar($fleet->planet_id)
                ->assignable()
                ->where('ship_class', $shipClass)
                ->orderBy('id')
                ->lockForUpdate()
                ->limit($quantity)
                ->get();

            if ($candidates->count() < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('Only :count :class hull(s) available in the hangar.', [
                        'count' => $candidates->count(),
                        'class' => $shipClass,
                    ]),
                ]);
            }

            $moved = 0;
            foreach ($candidates as $ship) {
                if ($ship->fleet_id !== null) {
                    continue;
                }
                $ship->update(['fleet_id' => $fleet->id]);
                $moved++;
            }

            if ($moved < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('Could not assign enough hulls. Try again.'),
                ]);
            }

            return $moved;
        });
    }

    public function releaseShipsFromFleet(User $user, Fleet $fleet, string $shipClass, int $quantity): int
    {
        $this->assertFleetOwnership($user, $fleet);
        $quantity = max(1, min(999, $quantity));

        return DB::transaction(function () use ($user, $fleet, $shipClass, $quantity): int {
            $assigned = Ship::query()
                ->where('user_id', $user->id)
                ->where('fleet_id', $fleet->id)
                ->where('ship_class', $shipClass)
                ->where('status', ShipStatus::Idle)
                ->orderBy('id')
                ->lockForUpdate()
                ->limit($quantity)
                ->get();

            if ($assigned->count() < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('Only :count :class hull(s) in this fleet can be released.', [
                        'count' => $assigned->count(),
                        'class' => $shipClass,
                    ]),
                ]);
            }

            foreach ($assigned as $ship) {
                $ship->update(['fleet_id' => null]);
            }

            return $assigned->count();
        });
    }

    /**
     * @return list<array{ship_class: string, count: int, assignable: int}>
     */
    public function hangarStacks(User $user, int $planetId): array
    {
        $rows = Ship::query()
            ->where('user_id', $user->id)
            ->inHangar($planetId)
            ->selectRaw('ship_class, count(*) as total')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as assignable_count', [ShipStatus::Idle->value])
            ->groupBy('ship_class')
            ->orderBy('ship_class')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'ship_class' => (string) $row->ship_class,
                'count' => (int) $row->total,
                'assignable' => (int) $row->assignable_count,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{ship_class: string, count: int, idle: int}>
     */
    public function fleetComposition(Fleet $fleet): array
    {
        $rows = Ship::query()
            ->where('fleet_id', $fleet->id)
            ->selectRaw('ship_class, count(*) as total')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as idle_count', [ShipStatus::Idle->value])
            ->groupBy('ship_class')
            ->orderBy('ship_class')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'ship_class' => (string) $row->ship_class,
                'count' => (int) $row->total,
                'idle' => (int) $row->idle_count,
            ];
        }

        return $out;
    }

    public function assertFleetOwnership(User $user, Fleet $fleet): void
    {
        if ((int) $fleet->user_id !== (int) $user->id) {
            abort(403);
        }
    }

    private function assertFleetNotOnSupportMission(Fleet $fleet): void
    {
        $active = FleetSupportMission::query()
            ->where('fleet_id', $fleet->id)
            ->whereIn('status', FleetSupportMissionStatus::commitsFleet())
            ->exists();

        if ($active) {
            throw ValidationException::withMessages([
                'fleet' => __('Fleet is committed to a support mission.'),
            ]);
        }
    }

    private function assertFleetNotOnStrike(Fleet $fleet): void
    {
        $active = FleetStrike::query()
            ->where('fleet_id', $fleet->id)
            ->whereIn('status', FleetStrikeStatus::active())
            ->exists();

        if ($active) {
            throw ValidationException::withMessages([
                'fleet' => __('Fleet is committed to an active strike.'),
            ]);
        }
    }

    /**
     * @return array{hangar_total: int, assigned_total: int, fleet_count: int}
     */
    public function summaryForPlanet(User $user, int $planetId): array
    {
        $roundId = GameRound::active()?->id;

        $hangarTotal = Ship::query()
            ->where('user_id', $user->id)
            ->inHangar($planetId)
            ->count();

        $assignedTotal = Ship::query()
            ->where('user_id', $user->id)
            ->where('planet_id', $planetId)
            ->whereNotNull('fleet_id')
            ->count();

        $fleetCount = Fleet::query()
            ->where('user_id', $user->id)
            ->where('planet_id', $planetId)
            ->when($roundId !== null, fn ($q) => $q->where('game_round_id', $roundId))
            ->count();

        return [
            'hangar_total' => $hangarTotal,
            'assigned_total' => $assignedTotal,
            'fleet_count' => $fleetCount,
        ];
    }
}
