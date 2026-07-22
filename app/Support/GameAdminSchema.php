<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

class GameAdminSchema
{
    /**
     * @var list<string>
     */
    public const TABLES = [
        'mining_actions',
        'game_settings',
        'game_rounds',
        'ship_templates',
    ];

    public static function isReady(): bool
    {
        return self::missingTables() === [];
    }

    /**
     * @return list<string>
     */
    public static function missingTables(): array
    {
        $missing = [];

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                $missing[] = $table;
            }
        }

        return $missing;
    }
}
