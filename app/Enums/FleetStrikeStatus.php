<?php

namespace App\Enums;

enum FleetStrikeStatus: string
{
    case Scheduled = 'scheduled';
    case InTransit = 'in_transit';
    case Arrived = 'arrived';
    case EngagementReady = 'engagement_ready';
    case Resolving = 'resolving';
    case Resolved = 'resolved';
    case Returning = 'returning';
    case Returned = 'returned';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => __('Scheduled'),
            self::InTransit => __('In transit'),
            self::Arrived => __('Arrived'),
            self::EngagementReady => __('Engagement ready'),
            self::Resolving => __('Resolving'),
            self::Resolved => __('Resolved'),
            self::Returning => __('Returning home'),
            self::Returned => __('Returned'),
            self::Failed => __('Failed'),
            self::Cancelled => __('Cancelled'),
        };
    }

    /**
     * @return list<self>
     */
    public static function active(): array
    {
        return [
            self::Scheduled,
            self::InTransit,
            self::Arrived,
            self::EngagementReady,
            self::Resolving,
            self::Resolved,
            self::Returning,
        ];
    }
}
