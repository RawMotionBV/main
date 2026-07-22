<?php

namespace App\Support;

use App\Enums\AllianceRole;

/**
 * Alliance permission matrix (PHP-only — controllers/services gate on this, not Blade).
 */
final class AlliancePermission
{
    public const CREATE_ALLIANCE = 'create_alliance';

    public const PAY_ACTIVATION = 'pay_activation';

    public const JOIN_ALLIANCE = 'join_alliance';

    public const LEAVE_ALLIANCE = 'leave_alliance';

    public const INVITE_MEMBER = 'invite_member';

    public const KICK_MEMBER = 'kick_member';

    public const CHANGE_MEMBER_ROLE = 'change_member_role';

    public const UPDATE_PROFILE = 'update_profile';

    public const DISBAND = 'disband';

    public const PLEDGE_SUPPORT_TROOPS = 'pledge_support_troops';

    public const VIEW_LEADERBOARD = 'view_leaderboard';

    public const TRANSFER_LEADERSHIP = 'transfer_leadership';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::CREATE_ALLIANCE,
            self::PAY_ACTIVATION,
            self::JOIN_ALLIANCE,
            self::LEAVE_ALLIANCE,
            self::INVITE_MEMBER,
            self::KICK_MEMBER,
            self::CHANGE_MEMBER_ROLE,
            self::TRANSFER_LEADERSHIP,
            self::UPDATE_PROFILE,
            self::DISBAND,
            self::PLEDGE_SUPPORT_TROOPS,
            self::VIEW_LEADERBOARD,
        ];
    }

    public static function allows(AllianceRole $role, string $permission): bool
    {
        return in_array($permission, self::forRole($role), true);
    }

    /**
     * @return list<string>
     */
    public static function forRole(AllianceRole $role): array
    {
        return match ($role) {
            AllianceRole::Leader => [
                self::CREATE_ALLIANCE,
                self::PAY_ACTIVATION,
                self::JOIN_ALLIANCE,
                self::LEAVE_ALLIANCE,
                self::INVITE_MEMBER,
                self::KICK_MEMBER,
                self::CHANGE_MEMBER_ROLE,
                self::TRANSFER_LEADERSHIP,
                self::UPDATE_PROFILE,
                self::DISBAND,
                self::PLEDGE_SUPPORT_TROOPS,
                self::VIEW_LEADERBOARD,
            ],
            AllianceRole::FleetCommander => [
                self::JOIN_ALLIANCE,
                self::LEAVE_ALLIANCE,
                self::INVITE_MEMBER,
                self::KICK_MEMBER,
                self::CHANGE_MEMBER_ROLE,
                self::UPDATE_PROFILE,
                self::PLEDGE_SUPPORT_TROOPS,
                self::VIEW_LEADERBOARD,
            ],
            AllianceRole::Operative => [
                self::JOIN_ALLIANCE,
                self::LEAVE_ALLIANCE,
                self::PLEDGE_SUPPORT_TROOPS,
                self::VIEW_LEADERBOARD,
            ],
        };
    }
}
