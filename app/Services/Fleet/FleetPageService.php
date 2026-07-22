<?php

namespace App\Services\Fleet;

use App\Models\Fleet;
use App\Models\GameRound;
use App\Models\RoundPlanetAssignment;
use App\Models\Ship;
use App\Models\User;

final class FleetPageService
{
    public function __construct(
        private FleetManagementService $fleets,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(User $user, RoundPlanetAssignment $assignment): array
    {
        $assignment->load('planet');
        $planetId = (int) $assignment->planet_id;
        $roundId = GameRound::active()?->id;

        Ship::query()
            ->where('user_id', $user->id)
            ->whereNull('planet_id')
            ->whereNull('fleet_id')
            ->when($roundId !== null, fn ($q) => $q->where(function ($inner) use ($roundId): void {
                $inner->whereNull('game_round_id')->orWhere('game_round_id', $roundId);
            }))
            ->update([
                'planet_id' => $planetId,
                'game_round_id' => $roundId,
            ]);

        $fleetModels = Fleet::query()
            ->where('user_id', $user->id)
            ->where('planet_id', $planetId)
            ->when($roundId !== null, fn ($q) => $q->where('game_round_id', $roundId))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $fleets = [];
        foreach ($fleetModels as $fleet) {
            $fleets[] = [
                'id' => $fleet->id,
                'name' => $fleet->name,
                'intended_role' => $fleet->intended_role?->value,
                'intended_role_label' => $fleet->intended_role?->label() ?? __('General'),
                'ship_count' => $fleet->ships()->count(),
                'composition' => $this->fleets->fleetComposition($fleet),
            ];
        }

        return [
            'planet' => $assignment->planet,
            'assignment_id' => $assignment->id,
            'hangar' => $this->fleets->hangarStacks($user, $planetId),
            'hangar_total' => array_sum(array_column($this->fleets->hangarStacks($user, $planetId), 'count')),
            'fleets' => $fleets,
            'summary' => $this->fleets->summaryForPlanet($user, $planetId),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function dashboardSummary(User $user): ?array
    {
        $roundId = GameRound::active()?->id;
        if ($roundId === null) {
            return null;
        }

        $assignment = RoundPlanetAssignment::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $roundId)
            ->with('planet')
            ->first();

        if ($assignment === null) {
            return null;
        }

        $summary = $this->fleets->summaryForPlanet($user, (int) $assignment->planet_id);

        if ($summary['hangar_total'] + $summary['assigned_total'] === 0 && $summary['fleet_count'] === 0) {
            return null;
        }

        return array_merge($summary, [
            'planet_id' => $assignment->planet_id,
            'planet_name' => $assignment->planet?->name,
        ]);
    }
}
