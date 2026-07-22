<?php

namespace App\Services\Combat;

use App\Enums\FleetSupportMissionStatus;
use App\Enums\FleetStrikeStatus;
use App\Enums\ShipStatus;
use App\Models\Fleet;
use App\Models\FleetStrike;
use App\Models\FleetSupportMission;
use App\Models\GameRound;
use App\Models\Ship;
use App\Models\User;
use App\Support\CombatPower;

final class FleetSupportPageService
{
    public function __construct(
        private FleetSupportTargetCatalogService $targets,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(User $user, GameRound $round, int $originPlanetId): array
    {
        $fleets = Fleet::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->where('planet_id', $originPlanetId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $fleetCards = [];
        foreach ($fleets as $fleet) {
            $ships = Ship::query()->where('fleet_id', $fleet->id)->get();
            $idle = $ships->where('status', ShipStatus::Idle);

            $blocked = $this->fleetBlockedReason($fleet);
            $fleetCards[] = [
                'id' => $fleet->id,
                'name' => $fleet->name,
                'role_label' => $fleet->intended_role?->label() ?? __('General'),
                'idle_count' => $idle->count(),
                'support_power' => (int) $idle->sum(fn ($s) => CombatPower::shipContribution($s)),
                'can_support' => $blocked === null && $idle->count() > 0,
                'blocked_reason' => $blocked,
            ];
        }

        $sampleTravel = 600;
        $active = FleetSupportMission::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->whereIn('status', FleetSupportMissionStatus::commitsFleet())
            ->with(['targetPlanet', 'beneficiary.playerProfile', 'fleetStrike'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (FleetSupportMission $m) => [
                'id' => $m->id,
                'type' => $m->mission_type->value,
                'type_label' => $m->mission_type->label(),
                'status' => $m->status->value,
                'status_label' => $m->status->label(),
                'target' => ($m->beneficiary?->playerProfile?->commander_name ?? '?').' @ '.($m->targetPlanet?->name ?? '?'),
                'arrives_label' => $m->arrives_at?->format('M j, H:i').' UTC',
                'strike_id' => $m->fleet_strike_id,
            ])
            ->all();

        return [
            'fleets' => $fleetCards,
            'reinforcement_targets' => $this->targets->reinforcementTargets($user, $round, $originPlanetId),
            'interception_targets' => $this->targets->interceptionTargets($user, $round, $originPlanetId, $sampleTravel),
            'active_missions' => $active,
        ];
    }

    private function fleetBlockedReason(Fleet $fleet): ?string
    {
        if (FleetSupportMission::query()->where('fleet_id', $fleet->id)->whereIn('status', FleetSupportMissionStatus::commitsFleet())->exists()) {
            return __('Fleet on support mission.');
        }

        if (FleetStrike::query()->where('fleet_id', $fleet->id)->whereIn('status', FleetStrikeStatus::active())->exists()) {
            return __('Fleet committed to strike.');
        }

        return null;
    }
}
