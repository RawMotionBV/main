<?php

namespace App\Support;

/**
 * Admin role names stored in the roles table.
 */
final class AdminRole
{
    public const SUPER_ADMIN = 'super_admin';

    public const GAME_ADMIN = 'game_admin';

    public const CONTENT_MANAGER = 'content_manager';

    public const BALANCE_MANAGER = 'balance_manager';

    public const SUPPORT_VIEWER = 'support_viewer';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::SUPER_ADMIN,
            self::GAME_ADMIN,
            self::CONTENT_MANAGER,
            self::BALANCE_MANAGER,
            self::SUPPORT_VIEWER,
        ];
    }
}
