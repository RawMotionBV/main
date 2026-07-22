<?php

namespace App\Enums;

enum AllianceActivationStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Waived = 'waived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
