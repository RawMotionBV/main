<?php

namespace App\Services\Combat;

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

final class FleetStrikeSchedulingService
{
    public function __construct(
        private AttackTargetCatalogService $targets,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function preview(User $attacker, Fleet $fleet, User $defender, Planet $targetPlanet, GameRound $round): array
    {
        $this->assertFleetReadyForStrike($attacker, $fleet, $round);

        $originPlanet = Planet::query()->findOrFail($fleet->planet_id);
        $blocked = collect($this->targets->targetsForAttacker($attacker, $round, (int) $originPlanet->id))
            ->first(fn ($row) => (int) $row['user_id'] === (int) $defender->id
                && (int) $row['planet_id'] === (int) $targetPlanet->id);

        if ($blocked === null || ! ($blocked['can_attack'] ?? false)) {
            throw ValidationException::withMessages([
                'target' => $blocked['blocked_reason'] ?? __('Invalid attack target.'),
            ]);
        }

        $ships = $this->strikeShips($fleet);
        $travelSeconds = $this->travelSecondsForShips($ships);
        $departsAt = now();
        $arrivesAt = $departsAt->copy()->addSeconds($travelSeconds);
        $returnSeconds = (int) round($travelSeconds * 1.25);
        $returnsAt = $arrivesAt->copy()->addSeconds($returnSeconds);

        $attackPower = (int) $ships->sum(fn (Ship $s) => CombatPower::shipContribution($s));

        return [
            'fleet_id' => $fleet->id,
            'fleet_name' => $fleet->name,
            'origin_planet_name' => $originPlanet->name,
            'target_commander' => $defender->playerProfile?->commander_name ?? $defender->name,
            'target_planet_name' => $targetPlanet->name,
            'ship_count' => $ships->count(),
            'attack_power' => $attackPower,
            'travel_seconds' => $travelSeconds,
            'travel_label' => $this->formatDuration($travelSeconds),
            'departs_label' => $departsAt->format('M j, H:i').' UTC',
            'arrives_label' => $arrivesAt->format('M j, H:i').' UTC',
            'returns_label' => $returnsAt->format('M j, H:i').' UTC',
            'outcome_hint' => __('Engagement begins on arrival; defender may rally allies before battle launch.'),
        ];
    }

    public function confirmAndSchedule(
        User $attacker,
        Fleet $fleet,
        User $defender,
        Planet $targetPlanet,
        GameRound $round,
    ): FleetStrike {
        $preview = $this->preview($attacker, $fleet, $defender, $targetPlanet, $round);

        return DB::transaction(function () use ($attacker, $fleet, $defender, $targetPlanet, $round, $preview): FleetStrike {
            $this->assertFleetReadyForStrike($attacker, $fleet, $round);
            $ships = $this->strikeShips($fleet);
            if ($ships->isEmpty()) {
                throw ValidationException::withMessages(['fleet' => __('Fleet has no idle hulls ready for deployment.')]);
            }
            $shipIds = $ships->pluck('id')->all();
            $travelSeconds = (int) $preview['travel_seconds'];
            $departsAt = now();
            $arrivesAt = $departsAt->copy()->addSeconds($travelSeconds);

            $queueItem = TimedQueueItem::query()->create([
                'user_id' => $attacker->id,
                'game_round_id' => $round->id,
                'queue_type' => TimedQueueType::FleetStrike,
                'subject_key' => (string) $fleet->id,
                'quantity' => $ships->count(),
                'status' => TimedQueueStatus::Active,
                'position' => 1,
                'cost_snapshot' => [],
                'duration_seconds' => $travelSeconds,
                'started_at' => $departsAt,
                'completes_at' => $arrivesAt,
                'meta' => [
                    'title' => __('Strike: :fleet → :world', [
                        'fleet' => $fleet->name,
                        'world' => $targetPlanet->name,
                    ]),
                    'fleet_strike' => true,
                    'target_user_id' => $defender->id,
                    'target_planet_id' => $targetPlanet->id,
                    'origin_planet_id' => $fleet->planet_id,
                    'ship_ids' => $shipIds,
                ],
            ]);

            Ship::query()
                ->whereIn('id', $shipIds)
                ->update(['status' => ShipStatus::Deployed]);

            return FleetStrike::query()->create([
                'user_id' => $attacker->id,
                'game_round_id' => $round->id,
                'fleet_id' => $fleet->id,
                'origin_planet_id' => $fleet->planet_id,
                'target_user_id' => $defender->id,
                'target_planet_id' => $targetPlanet->id,
                'timed_queue_item_id' => $queueItem->id,
                'status' => FleetStrikeStatus::InTransit,
                'ship_ids' => $shipIds,
                'ship_count' => $ships->count(),
                'attack_power_snapshot' => (int) $preview['attack_power'],
                'travel_seconds' => $travelSeconds,
                'departs_at' => $departsAt,
                'arrives_at' => $arrivesAt,
                'returns_at' => $arrivesAt->copy()->addSeconds((int) round($travelSeconds * 1.25)),
                'meta' => ['preview' => $preview],
            ]);
        });
    }

    /**
     * @return Collection<int, Ship>
     */
    public function strikeShips(Fleet $fleet): Collection
    {
        return Ship::query()
            ->where('fleet_id', $fleet->id)
            ->where('status', ShipStatus::Idle)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function assertFleetReadyForStrike(User $attacker, Fleet $fleet, GameRound $round): void
    {
        if ((int) $fleet->user_id !== (int) $attacker->id) {
            abort(403);
        }

        if ((int) $fleet->game_round_id !== (int) $round->id) {
            throw ValidationException::withMessages(['fleet' => __('Fleet is not part of the active season.')]);
        }

        $activeStrike = FleetStrike::query()
            ->where('fleet_id', $fleet->id)
            ->whereIn('status', FleetStrikeStatus::active())
            ->exists();

        if ($activeStrike) {
            throw ValidationException::withMessages(['fleet' => __('This fleet is already committed to an operation.')]);
        }

        $activeSupport = FleetSupportMission::query()
            ->where('fleet_id', $fleet->id)
            ->whereIn('status', \App\Enums\FleetSupportMissionStatus::commitsFleet())
            ->exists();

        if ($activeSupport) {
            throw ValidationException::withMessages(['fleet' => __('This fleet is committed to a support mission.')]);
        }

        $idleCount = Ship::query()
            ->where('fleet_id', $fleet->id)
            ->where('status', ShipStatus::Idle)
            ->count();

        if ($idleCount < 1) {
            throw ValidationException::withMessages(['fleet' => __('Fleet has no idle hulls ready for deployment.')]);
        }

        $power = (int) Ship::query()
            ->where('fleet_id', $fleet->id)
            ->where('status', ShipStatus::Idle)
            ->get()
            ->sum(fn (Ship $s) => CombatPower::shipContribution($s));

        $min = (int) GalacticSettings::get('war.battle.min_fleet_power', config('galactic.war.battle.min_fleet_power', 30));
        if ($power < $min) {
            throw ValidationException::withMessages([
                'fleet' => __('Fleet combat power too low (min :min).', ['min' => $min]),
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
