<?php

namespace App\Enums;

enum FleetSupportMissionStatus: string
{
    case Scheduled = 'scheduled';
    case EnRoute = 'en_route';
    case Stationed = 'stationed';
    case Applied = 'applied';
    case Intercepted = 'intercepted';
    case Blocked = 'blocked';
    case Canceled = 'canceled';
    case Expired = 'expired';
    case Returning = 'returning';
    case Returned = 'returned';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => __('Scheduled'),
            self::EnRoute => __('En route'),
            self::Stationed => __('Stationed'),
            self::Applied => __('Applied to battle'),
            self::Intercepted => __('Intercept complete'),
            self::Blocked => __('Blocked'),
            self::Canceled => __('Canceled'),
            self::Expired => __('Expired'),
            self::Returning => __('Returning'),
            self::Returned => __('Returned'),
            self::Failed => __('Failed'),
        };
    }

    /**
     * @return list<self>
     */
    public static function commitsFleet(): array
    {
        return [
            self::Scheduled,
            self::EnRoute,
            self::Stationed,
            self::Applied,
            self::Intercepted,
            self::Returning,
        ];
    }
}
