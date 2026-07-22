<?php

namespace App\Services\Combat;

use App\Models\AllianceMember;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use Illuminate\Support\Collection;

final class AttackTargetCatalogService
{
    /**
     * @return list<array{
     *     user_id: int,
     *     commander_name: string,
     *     planet_id: int,
     *     planet_name: string,
     *     blocked_reason: string|null,
     *     can_attack: bool
     * }>
     */
    public function targetsForAttacker(User $attacker, GameRound $round, ?int $originPlanetId = null): array
    {
        $assignments = RoundPlanetAssignment::query()
            ->where('game_round_id', $round->id)
            ->where('user_id', '!=', $attacker->id)
            ->with(['user.playerProfile', 'planet'])
            ->get();

        $out = [];
        foreach ($assignments as $assignment) {
            $defender = $assignment->user;
            if ($defender === null || $assignment->planet === null) {
                continue;
            }

            $blocked = $this->blockedReason($attacker, $defender, $assignment->planet, $originPlanetId);

            $out[] = [
                'user_id' => (int) $defender->id,
                'commander_name' => (string) ($defender->playerProfile?->commander_name ?? $defender->name),
                'planet_id' => (int) $assignment->planet_id,
                'planet_name' => (string) $assignment->planet->name,
                'blocked_reason' => $blocked,
                'can_attack' => $blocked === null,
            ];
        }

        usort($out, fn ($a, $b) => strcmp($a['planet_name'], $b['planet_name']));

        return $out;
    }

    private function blockedReason(User $attacker, User $defender, Planet $planet, ?int $originPlanetId): ?string
    {
        if ($originPlanetId !== null && (int) $planet->id === $originPlanetId) {
            return __('Cannot strike your own colony.');
        }

        if ($this->shareAlliance($attacker->id, $defender->id)) {
            return __('Allied commander — diplomacy block.');
        }

        if (! $planet->is_active) {
            return __('Target world inactive.');
        }

        return null;
    }

    private function shareAlliance(int $userA, int $userB): bool
    {
        $allianceA = AllianceMember::query()->where('user_id', $userA)->whereNull('left_at')->value('alliance_id');
        $allianceB = AllianceMember::query()->where('user_id', $userB)->whereNull('left_at')->value('alliance_id');

        return $allianceA !== null && $allianceA === $allianceB;
    }
}
