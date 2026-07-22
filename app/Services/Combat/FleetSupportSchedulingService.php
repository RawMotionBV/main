<?php

namespace App\Services\Combat;

use App\Enums\FleetSupportMissionStatus;
use App\Enums\FleetSupportMissionType;
use App\Enums\FleetStrikeStatus;
use App\Enums\ShipStatus;
use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\Fleet;
use App\Models\FleetStrike;
use App\Models\FleetSupportMission;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\Ship;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Support\CombatPower;
use App\Support\GalacticSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FleetSupportSchedulingService
{
    public function __construct(
        private FleetSupportTargetCatalogService $targets,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function previewReinforcement(
        User $supporter,
        Fleet $fleet,
        User $beneficiary,
        Planet $targetPlanet,
        GameRound $round,
    ): array {
        $this->assertFleetReady($supporter, $fleet, $round, FleetSupportMissionType::Reinforcement);
        $this->assertReinforcementTarget($supporter, $beneficiary, $targetPlanet, $round, (int) $fleet->planet_id);

        return $this->buildPreview($fleet, $beneficiary, $targetPlanet, FleetSupportMissionType::Reinforcement, null);
    }

    /**
     * @return array<string, mixed>
     */
    public function previewInterception(
        User $supporter,
        Fleet $fleet,
        FleetStrike $strike,
        GameRound $round,
    ): array {
        $this->assertFleetReady($supporter, $fleet, $round, FleetSupportMissionType::Interception);
        $this->assertInterceptionTarget($supporter, $strike, $fleet);

        $beneficiary = $strike->targetUser;
        $planet = $strike->targetPlanet;
        if ($beneficiary === null || $planet === null) {
            throw ValidationException::withMessages(['strike' => __('Strike target missing.')]);
        }

        return $this->buildPreview($fleet, $beneficiary, $planet, FleetSupportMissionType::Interception, $strike);
    }

    public function confirmReinforcement(
        User $supporter,
        Fleet $fleet,
        User $beneficiary,
        Planet $targetPlanet,
        GameRound $round,
    ): FleetSupportMission {
        $preview = $this->previewReinforcement($supporter, $fleet, $beneficiary, $targetPlanet, $round);

        return $this->persistMission(
            $supporter,
            $fleet,
            $beneficiary,
            $targetPlanet,
            $round,
            FleetSupportMissionType::Reinforcement,
            null,
            $preview,
        );
    }

    public function confirmInterception(
        User $supporter,
        Fleet $fleet,
        FleetStrike $strike,
        GameRound $round,
    ): FleetSupportMission {
        $preview = $this->previewInterception($supporter, $fleet, $strike, $round);

        return $this->persistMission(
            $supporter,
            $fleet,
            $strike->targetUser,
            $strike->targetPlanet,
            $round,
            FleetSupportMissionType::Interception,
            $strike,
            $preview,
        );
    }

    /**
     * @return Collection<int, Ship>
     */
    public function missionShips(Fleet $fleet): Collection
    {
        return Ship::query()
            ->where('fleet_id', $fleet->id)
            ->where('status', ShipStatus::Idle)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function assertFleetReady(User $supporter, Fleet $fleet, GameRound $round, FleetSupportMissionType $type): void
    {
        if ((int) $fleet->user_id !== (int) $supporter->id) {
            abort(403);
        }

        if ((int) $fleet->game_round_id !== (int) $round->id) {
            throw ValidationException::withMessages(['fleet' => __('Fleet is not part of the active season.')]);
        }

        $activeMission = FleetSupportMission::query()
            ->where('fleet_id', $fleet->id)
            ->whereIn('status', FleetSupportMissionStatus::commitsFleet())
            ->exists();

        if ($activeMission) {
            throw ValidationException::withMessages(['fleet' => __('Fleet is committed to another support operation.')]);
        }

        $activeStrike = \App\Models\FleetStrike::query()
            ->where('fleet_id', $fleet->id)
            ->whereIn('status', FleetStrikeStatus::active())
            ->exists();

        if ($activeStrike) {
            throw ValidationException::withMessages(['fleet' => __('Fleet is committed to an attack operation.')]);
        }

        $idleCount = Ship::query()->where('fleet_id', $fleet->id)->where('status', ShipStatus::Idle)->count();
        if ($idleCount < 1) {
            throw ValidationException::withMessages(['fleet' => __('Fleet has no idle hulls ready for deployment.')]);
        }

        $min = (int) GalacticSettings::get('war.fleet_support.min_fleet_power', config('galactic.war.fleet_support.min_fleet_power', 20));
        $power = (int) Ship::query()->where('fleet_id', $fleet->id)->where('status', ShipStatus::Idle)->get()
            ->sum(fn (Ship $s) => CombatPower::shipContribution($s));
        if ($power < $min) {
            throw ValidationException::withMessages(['fleet' => __('Fleet combat power too low (min :min).', ['min' => $min])]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPreview(
        Fleet $fleet,
        User $beneficiary,
        Planet $targetPlanet,
        FleetSupportMissionType $type,
        ?FleetStrike $strike,
    ): array {
        $originPlanet = Planet::query()->findOrFail($fleet->planet_id);
        $ships = Ship::query()->where('fleet_id', $fleet->id)->where('status', ShipStatus::Idle)->get();
        $travelSeconds = $this->travelSecondsForShips($ships);
        $departsAt = now();
        $arrivesAt = $departsAt->copy()->addSeconds($travelSeconds);
        $deadline = $strike !== null ? $this->targets->strikeDefenseDeadline($strike) : null;

        return [
            'mission_type' => $type->value,
            'fleet_id' => $fleet->id,
            'fleet_name' => $fleet->name,
            'origin_planet_name' => $originPlanet->name,
            'beneficiary_name' => $beneficiary->playerProfile?->commander_name ?? $beneficiary->name,
            'target_planet_name' => $targetPlanet->name,
            'fleet_strike_id' => $strike?->id,
            'ship_count' => $ships->count(),
            'support_power' => (int) $ships->sum(fn (Ship $s) => CombatPower::shipContribution($s)),
            'travel_seconds' => $travelSeconds,
            'travel_label' => $this->formatDuration($travelSeconds),
            'arrives_label' => $arrivesAt->format('M j, H:i').' UTC',
            'defense_deadline_label' => $deadline?->format('M j, H:i').' UTC',
            'outcome_hint' => $type === FleetSupportMissionType::Interception
                ? __('Interception engages the strike before planetary battle resolution.')
                : __('Reinforcements add defensive power if they arrive before battle resolution.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $preview
     */
    private function persistMission(
        User $supporter,
        Fleet $fleet,
        User $beneficiary,
        Planet $targetPlanet,
        GameRound $round,
        FleetSupportMissionType $type,
        ?FleetStrike $strike,
        array $preview,
    ): FleetSupportMission {
        return DB::transaction(function () use ($supporter, $fleet, $beneficiary, $targetPlanet, $round, $type, $strike, $preview): FleetSupportMission {
            $ships = $this->missionShips($fleet);
            if ($ships->isEmpty()) {
                throw ValidationException::withMessages(['fleet' => __('No idle hulls available.')]);
            }

            $shipIds = $ships->pluck('id')->all();
            $travelSeconds = (int) $preview['travel_seconds'];
            $departsAt = now();
            $arrivesAt = $departsAt->copy()->addSeconds($travelSeconds);
            $deadline = $strike !== null ? $this->targets->strikeDefenseDeadline($strike) : null;

            $queueItem = TimedQueueItem::query()->create([
                'user_id' => $supporter->id,
                'game_round_id' => $round->id,
                'queue_type' => TimedQueueType::FleetSupportTransit,
                'subject_key' => (string) $fleet->id,
                'quantity' => $ships->count(),
                'status' => TimedQueueStatus::Active,
                'position' => 1,
                'cost_snapshot' => [],
                'duration_seconds' => $travelSeconds,
                'started_at' => $departsAt,
                'completes_at' => $arrivesAt,
                'meta' => [
                    'mission_type' => $type->value,
                    'title' => $type->label().': '.$targetPlanet->name,
                ],
            ]);

            Ship::query()->whereIn('id', $shipIds)->update(['status' => ShipStatus::Deployed]);

            return FleetSupportMission::query()->create([
                'user_id' => $supporter->id,
                'game_round_id' => $round->id,
                'mission_type' => $type,
                'fleet_id' => $fleet->id,
                'origin_planet_id' => $fleet->planet_id,
                'beneficiary_user_id' => $beneficiary->id,
                'target_planet_id' => $targetPlanet->id,
                'fleet_strike_id' => $strike?->id,
                'timed_queue_item_id' => $queueItem->id,
                'status' => FleetSupportMissionStatus::EnRoute,
                'ship_ids' => $shipIds,
                'ship_count' => $ships->count(),
                'power_snapshot' => (int) $preview['support_power'],
                'travel_seconds' => $travelSeconds,
                'departs_at' => $departsAt,
                'arrives_at' => $arrivesAt,
                'defense_deadline_at' => $deadline,
                'meta' => ['preview' => $preview],
            ]);
        });
    }

    private function assertReinforcementTarget(User $supporter, User $beneficiary, Planet $planet, GameRound $round, int $originPlanetId): void
    {
        $row = collect($this->targets->reinforcementTargets($supporter, $round, $originPlanetId))
            ->first(fn ($t) => (int) $t['user_id'] === (int) $beneficiary->id && (int) $t['planet_id'] === (int) $planet->id);

        if ($row === null || ! ($row['can_support'] ?? false)) {
            throw ValidationException::withMessages([
                'target' => $row['blocked_reason'] ?? __('Invalid reinforcement target.'),
            ]);
        }
    }

    private function assertInterceptionTarget(User $supporter, FleetStrike $strike, Fleet $fleet): void
    {
        if ($strike->combat_resolved_at !== null) {
            throw ValidationException::withMessages(['strike' => __('Strike already resolved.')]);
        }

        $ships = Ship::query()->where('fleet_id', $fleet->id)->where('status', ShipStatus::Idle)->get();
        $travel = $this->travelSecondsForShips($ships);
        $targets = $this->targets->interceptionTargets($supporter, GameRound::query()->findOrFail($strike->game_round_id), (int) $fleet->planet_id, $travel);
        $row = collect($targets)->firstWhere('fleet_strike_id', $strike->id);

        if ($row === null || ! ($row['can_intercept'] ?? false)) {
            throw ValidationException::withMessages([
                'strike' => $row['blocked_reason'] ?? __('Interception not allowed for this strike.'),
            ]);
        }
    }

    /**
     * @param  Collection<int, Ship>  $ships
     */
    private function travelSecondsForShips(Collection $ships): int
    {
        $slowest = (int) max(1, $ships->min('speed') ?? 20);
        $baseMinutes = (float) GalacticSettings::get('war.travel.base_minutes', 20);

        return max(60, (int) round($baseMinutes * 60 * (50 / $slowest)));
    }

    private function formatDuration(int $seconds): string
    {
        if ($seconds >= 3600) {
            return __(':h h', ['h' => number_format($seconds / 3600, 1)]);
        }
        if ($seconds >= 60) {
            return __(':m min', ['m' => (int) ceil($seconds / 60)]);
        }

        return __(':s s', ['s' => $seconds]);
    }
}
