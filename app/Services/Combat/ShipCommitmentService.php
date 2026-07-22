<?php

namespace App\Services\Combat;

use App\Enums\BattleStatus;
use App\Models\Battle;
use App\Models\BattleParticipant;
use App\Models\User;
use App\Support\CombatPower;
use Illuminate\Support\Collection;

class ShipCommitmentService
{
    public function ownedCombatReadyCount(User $user): int
    {
        return CombatPower::combatReadyShips($user)->count();
    }

    public function committedShipCount(User $user, ?int $excludeBattleId = null): int
    {
        $query = BattleParticipant::query()
            ->where('user_id', $user->id)
            ->whereHas('battle', function ($q) use ($excludeBattleId): void {
                $q->whereIn('status', BattleStatus::active());
                if ($excludeBattleId !== null) {
                    $q->where('id', '!=', $excludeBattleId);
                }
            });

        return (int) $query->sum('ships_committed');
    }

    public function availableShipCount(User $user, ?int $excludeBattleId = null): int
    {
        return max(0, $this->ownedCombatReadyCount($user) - $this->committedShipCount($user, $excludeBattleId));
    }

    public function assertCanCommit(User $user, int $shipsToCommit, ?int $excludeBattleId = null): void
    {
        if ($shipsToCommit < 1) {
            throw new \InvalidArgumentException(__('Commit at least one ship.'));
        }

        $available = $this->availableShipCount($user, $excludeBattleId);

        if ($shipsToCommit > $available) {
            throw new \InvalidArgumentException(__('Only :count ships available for commitment.', ['count' => $available]));
        }

        if ($shipsToCommit > $this->ownedCombatReadyCount($user)) {
            throw new \InvalidArgumentException(__('Cannot commit more ships than you own.'));
        }
    }

    /**
     * @return Collection<int, \App\Models\Ship>
     */
    public function topShipsForCommitment(User $user, int $count): Collection
    {
        return CombatPower::combatReadyShips($user)
            ->sortByDesc(fn ($ship) => CombatPower::shipContribution($ship))
            ->take($count)
            ->values();
    }

    public function attackPowerForShips(Collection $ships): int
    {
        return (int) $ships->sum(fn ($ship) => CombatPower::shipContribution($ship));
    }

    public function defensePowerForShips(Collection $ships): int
    {
        return (int) $ships->sum(fn ($ship) => (int) round($ship->defense * 1.15 + $ship->health * 0.2));
    }
}
