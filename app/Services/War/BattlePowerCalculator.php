<?php

namespace App\Services\War;

use App\Models\GameRound;
use App\Models\PlayerRoundScore;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use App\Support\CombatPower;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class BattlePowerCalculator
{
    public function __construct(
        private readonly ResearchService $researchService,
    ) {}

    /**
     * Attack-oriented effective power for PvP battles.
     */
    public function attackPower(User $user): int
    {
        $shipSum = (int) CombatPower::combatReadyShips($user)
            ->sum(fn ($ship) => (int) $ship->attack + (int) $ship->defense);

        $bonus = $this->researchService->attackBonusFraction($user);

        return (int) round($shipSum * (1 + $bonus));
    }

    /**
     * Defense-oriented effective power (primary + supports).
     */
    public function defensePower(User $user): int
    {
        $shipSum = (int) CombatPower::combatReadyShips($user)
            ->sum(fn ($ship) => (int) $ship->attack + (int) $ship->defense);

        $bonus = $this->researchService->defenseBonusFraction($user);

        return (int) round($shipSum * (1 + $bonus));
    }

    public function attackPowerFromSnapshot(User $user, int $snapshotPower): int
    {
        $bonus = $this->researchService->attackBonusFraction($user);

        return (int) round(max(1, $snapshotPower) * (1 + $bonus));
    }
}
