<?php

namespace App\Enums;

enum AllianceRole: string
{
    case Leader = 'alliance_leader';
    case FleetCommander = 'fleet_commander';
    case Operative = 'operative';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Galactic Commander display names (DB values stay stable for migrations).
     */
    public function label(): string
    {
        return match ($this) {
            self::Leader => __('Supreme Commander'),
            self::FleetCommander => __('Fleet Captain'),
            self::Operative => __('Operative'),
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Leader => 3,
            self::FleetCommander => 2,
            self::Operative => 1,
        };
    }

    public function canManage(self $other): bool
    {
        return $this->rank() > $other->rank();
    }
}
