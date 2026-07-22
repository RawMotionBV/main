<?php

namespace App\Enums;

enum LiveOpsCalendarItemType: string
{
    case RoundStart = 'round_start';
    case RoundEnd = 'round_end';
    case Maintenance = 'maintenance';
    case Announcement = 'announcement';
    case PatchRelease = 'patch_release';
    case LimitedEvent = 'limited_event';
    case RewardDistribution = 'reward_distribution';
    case CommsMilestone = 'comms_milestone';
    case InternalReminder = 'internal_reminder';

    /**
     * Types that can conflict on the live-ops timeline (overlap warnings).
     *
     * @return list<string>
     */
    public static function majorOverlapTypes(): array
    {
        return [
            self::RoundStart->value,
            self::RoundEnd->value,
            self::Maintenance->value,
            self::Announcement->value,
            self::PatchRelease->value,
            self::LimitedEvent->value,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::RoundStart => __('Round start'),
            self::RoundEnd => __('Round end'),
            self::Maintenance => __('Maintenance'),
            self::Announcement => __('Announcement'),
            self::PatchRelease => __('Patch release'),
            self::LimitedEvent => __('Limited event'),
            self::RewardDistribution => __('Reward distribution'),
            self::CommsMilestone => __('Comms milestone'),
            self::InternalReminder => __('Internal reminder'),
        };
    }
}
