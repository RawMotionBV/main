<?php

namespace App\Services\Combat;

use App\Enums\FleetStrikeStatus;
use App\Enums\ShipStatus;
use App\Models\Fleet;
use App\Models\FleetStrike;
use App\Models\GameRound;
use App\Models\Ship;
use App\Models\User;
use App\Support\CombatPower;

final class AttackPageService
{
    public function __construct(
        private AttackTargetCatalogService $targetCatalog,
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
            $deployed = $ships->where('status', ShipStatus::Deployed);

            $activeStrike = FleetStrike::query()
                ->where('fleet_id', $fleet->id)
                ->whereIn('status', FleetStrikeStatus::active())
                ->first();

            $blocked = null;
            $canUse = $idle->count() > 0 && $activeStrike === null;
            if ($activeStrike !== null) {
                $blocked = __('Fleet operation in progress (:status).', [
                    'status' => $activeStrike->status->label(),
                ]);
                $canUse = false;
            } elseif ($idle->count() === 0) {
                $blocked = __('No idle hulls in this fleet.');
                $canUse = false;
            }

            $attackPower = (int) $idle->sum(fn ($s) => CombatPower::shipContribution($s));
            $avgSpeed = $idle->count() > 0 ? (int) round($idle->avg('speed')) : 0;

            $fleetCards[] = [
                'id' => $fleet->id,
                'name' => $fleet->name,
                'role_label' => $fleet->intended_role?->label() ?? __('General'),
                'ship_count' => $ships->count(),
                'idle_count' => $idle->count(),
                'deployed_count' => $deployed->count(),
                'attack_power' => $attackPower,
                'avg_speed' => $avgSpeed,
                'can_attack' => $canUse,
                'blocked_reason' => $blocked,
            ];
        }

        $activeStrikes = FleetStrike::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->whereIn('status', FleetStrikeStatus::active())
            ->with(['fleet', 'targetPlanet', 'targetUser.playerProfile', 'timedQueueItem'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (FleetStrike $strike) => [
                'id' => $strike->id,
                'status' => $strike->status->value,
                'status_label' => $strike->status->label(),
                'combat_outcome' => $strike->combat_outcome,
                'fleet_name' => $strike->fleet?->name,
                'target_label' => ($strike->targetUser?->playerProfile?->commander_name ?? $strike->targetUser?->name)
                    .' @ '.($strike->targetPlanet?->name ?? '?'),
                'arrives_at' => $strike->arrives_at?->toIso8601String(),
                'arrives_label' => $strike->arrives_at?->format('M j, H:i').' UTC',
                'battle_id' => $strike->battle_id,
            ])
            ->all();

        return [
            'fleets' => $fleetCards,
            'targets' => $this->targetCatalog->targetsForAttacker($user, $round, $originPlanetId),
            'active_strikes' => $activeStrikes,
        ];
    }
}
