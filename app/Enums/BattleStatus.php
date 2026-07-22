<?php

namespace App\Enums;

enum BattleStatus: string
{
    /** War v1 — group attack staging before launch */
    case Pending = 'pending';

    case PendingDefense = 'pending_defense';

    case DefenseOpen = 'defense_open';

    case Locked = 'locked';

    case Resolving = 'resolving';

    case Resolved = 'resolved';

    case Cancelled = 'cancelled';

    /**
     * @return list<self>
     */
    public static function active(): array
    {
        return [
            self::Pending,
            self::PendingDefense,
            self::DefenseOpen,
            self::Locked,
            self::Resolving,
        ];
    }
}
