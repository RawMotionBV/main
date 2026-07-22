<?php

namespace App\Enums;

enum AllianceSupportTroopStatus: string
{
    case Pledged = 'pledged';
    case Pending = 'pending';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
