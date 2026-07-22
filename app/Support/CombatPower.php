<?php

namespace App\Support;

use App\Enums\SectorDangerLevel;
use App\Enums\ShipStatus;
use App\Models\Ship;
use App\Models\User;
use Illuminate\Support\Collection;

class CombatPower
{
    /**
     * Ships that can fight: idle or active, not damaged.
     *
     * @return Collection<int, Ship>
     */
    public static function combatReadyShips(User $user): Collection
    {
        return $user->ships()
            ->whereIn('status', [ShipStatus::Idle, ShipStatus::Active])
            ->get();
    }

    public static function shipContribution(Ship $ship): int
    {
        return (int) round(
            $ship->attack * 1.2
            + $ship->defense
            + ($ship->health * 0.35)
            + ($ship->speed * 0.25)
        );
    }

    public static function fleetPower(User $user): int
    {
        return (int) self::combatReadyShips($user)->sum(fn (Ship $ship) => self::shipContribution($ship));
    }

    public static function sectorDangerMultiplier(?SectorDangerLevel $sectorDanger): float
    {
        if ($sectorDanger === null) {
            return 1.0;
        }

        return match ($sectorDanger) {
            SectorDangerLevel::Low => 1.0,
            SectorDangerLevel::Medium => 1.12,
            SectorDangerLevel::High => 1.28,
        };
    }

    public static function encounterDangerMultiplier(SectorDangerLevel $encounterDanger): float
    {
        return match ($encounterDanger) {
            SectorDangerLevel::Low => 1.0,
            SectorDangerLevel::Medium => 1.2,
            SectorDangerLevel::High => 1.45,
        };
    }
}
