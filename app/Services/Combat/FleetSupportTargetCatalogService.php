<?php

namespace App\Services\Combat;

use App\Models\FleetStrike;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\RoundPlanetAssignment;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Enums\FleetStrikeStatus;
use App\Support\GalacticSettings;

final class FleetSupportTargetCatalogService
{
    public function __construct(
        private FleetSupportAllianceGate $alliance,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function reinforcementTargets(User $supporter, GameRound $round, int $originPlanetId): array
    {
        $assignments = RoundPlanetAssignment::query()
            ->where('game_round_id', $round->id)
            ->where('user_id', '!=', $supporter->id)
            ->with(['user.playerProfile', 'planet'])
            ->get();

        $out = [];
        foreach ($assignments as $assignment) {
            $ally = $assignment->user;
            $planet = $assignment->planet;
            if ($ally === null || $planet === null) {
                continue;
            }

            $blocked = $this->reinforcementBlockedReason($supporter, $ally, $planet, $originPlanetId);

            $out[] = [
                'user_id' => (int) $ally->id,
                'commander_name' => (string) ($ally->playerProfile?->commander_name ?? $ally->name),
                'planet_id' => (int) $planet->id,
                'planet_name' => (string) $planet->name,
                'blocked_reason' => $blocked,
                'can_support' => $blocked === null,
            ];
        }

        usort($out, fn ($a, $b) => strcmp($a['planet_name'], $b['planet_name']));

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function interceptionTargets(User $supporter, GameRound $round, int $originPlanetId, int $travelSeconds): array
    {
        $strikes = FleetStrike::query()
            ->where('game_round_id', $round->id)
            ->where('user_id', '!=', $supporter->id)
            ->whereIn('status', [
                FleetStrikeStatus::InTransit,
                FleetStrikeStatus::Arrived,
                FleetStrikeStatus::EngagementReady,
            ])
            ->whereNull('combat_resolved_at')
            ->with(['targetPlanet', 'targetUser.playerProfile', 'user.playerProfile', 'combatTimedQueueItem'])
            ->orderByDesc('id')
            ->get();

        $out = [];
        foreach ($strikes as $strike) {
            $defender = $strike->targetUser;
            if ($defender === null) {
                continue;
            }

            if (! $this->alliance->shareAlliance($supporter->id, (int) $defender->id)) {
                continue;
            }

            $deadline = $this->strikeDefenseDeadline($strike);
            $eta = now()->addSeconds($travelSeconds);
            $blocked = null;
            if ($deadline !== null && $eta->greaterThan($deadline)) {
                $blocked = __('Cannot intercept — arrival after defense window (:time UTC).', [
                    'time' => $deadline->format('M j, H:i'),
                ]);
            }

            $out[] = [
                'fleet_strike_id' => $strike->id,
                'attacker_name' => $strike->user?->playerProfile?->commander_name ?? $strike->user?->name,
                'defender_name' => $defender->playerProfile?->commander_name ?? $defender->name,
                'target_planet_id' => (int) $strike->target_planet_id,
                'target_planet_name' => $strike->targetPlanet?->name ?? '?',
                'beneficiary_user_id' => (int) $defender->id,
                'strike_status' => $strike->status->label(),
                'defense_deadline_label' => $deadline?->format('M j, H:i').' UTC',
                'blocked_reason' => $blocked,
                'can_intercept' => $blocked === null,
            ];
        }

        return $out;
    }

    public function strikeDefenseDeadline(FleetStrike $strike): ?\Illuminate\Support\Carbon
    {
        if ($strike->combatTimedQueueItem?->completes_at !== null) {
            return $strike->combatTimedQueueItem->completes_at;
        }

        if ($strike->arrives_at !== null) {
            $engagement = (int) GalacticSettings::get(
                'war.fleet_strike.engagement_seconds',
                config('galactic.war.fleet_strike.engagement_seconds', 30),
            );

            return $strike->arrives_at->copy()->addSeconds($engagement);
        }

        return null;
    }

    private function reinforcementBlockedReason(User $supporter, User $ally, Planet $planet, int $originPlanetId): ?string
    {
        if ((int) $planet->id === $originPlanetId) {
            return __('Use fleet management at this world for local defense.');
        }

        if (! $this->alliance->shareAlliance($supporter->id, (int) $ally->id)) {
            return __('Reinforcements require alliance membership.');
        }

        if (! $planet->is_active) {
            return __('Target world inactive.');
        }

        return null;
    }
}
