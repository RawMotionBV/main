<?php

namespace App\Support;

/**
 * Admin permission names (also registered as Laravel Gate abilities).
 */
final class AdminPermission
{
    public const ACCESS = 'admin.access';

    public const DASHBOARD_VIEW = 'admin.dashboard.view';

    public const PLAYERS_VIEW = 'admin.players.view';

    public const PLAYERS_MANAGE = 'admin.players.manage';

    public const MISSIONS_MANAGE = 'admin.missions.manage';

    public const FACTIONS_MANAGE = 'admin.factions.manage';

    public const SECTORS_MANAGE = 'admin.sectors.manage';

    public const MINES_MANAGE = 'admin.mines.manage';

    public const SHIPS_MANAGE = 'admin.ships.manage';

    public const ENCOUNTERS_MANAGE = 'admin.encounters.manage';

    public const WORLD_EVENTS_MANAGE = 'admin.world_events.manage';

    public const ROUNDS_MANAGE = 'admin.rounds.manage';

    public const SETTINGS_MANAGE = 'admin.settings.manage';

    public const BALANCE_VIEW = 'admin.balance.view';

    public const BALANCE_MANAGE = 'admin.balance.manage';

    public const ECONOMY_MANAGE = 'admin.economy.manage';

    public const SIMULATION_RUN = 'admin.simulation.run';

    public const ANALYTICS_VIEW = 'admin.analytics.view';

    public const RETENTION_VIEW = 'admin.retention.view';

    public const SUPPORT_VIEW = 'admin.support.view';

    public const SUPPORT_MANAGE = 'admin.support.manage';

    public const MESSAGING_VIEW = 'admin.messaging.view';

    public const MESSAGING_SEND = 'admin.messaging.send';

    public const LOGS_VIEW = 'admin.logs.view';

    public const USERS_MANAGE = 'admin.users.manage';

    public const HELP_MANAGE = 'admin.help.manage';

    public const CHANGELOG_VIEW = 'admin.changelog.view';

    public const CHANGELOG_MANAGE = 'admin.changelog.manage';

    public const SUGGESTIONS_VIEW = 'admin.suggestions.view';

    public const SUGGESTIONS_MANAGE = 'admin.suggestions.manage';

    public const CONTENT_VIEW = 'admin.content.view';

    public const CONTENT_MANAGE = 'admin.content.manage';

    public const LIVEOPS_VIEW = 'admin.liveops.view';

    public const LIVEOPS_MANAGE = 'admin.liveops.manage';

    public const MARKET_MANAGE = 'admin.market.manage';

    /** Reserved for future admin modules */
    public const RESEARCH_MANAGE = 'admin.research.manage';

    public const BUILDINGS_MANAGE = 'admin.buildings.manage';

    public const BATTLES_VIEW = 'admin.battles.view';

    public const ALLIANCES_VIEW = 'admin.alliances.view';

    public const ALLIANCES_MANAGE = 'admin.alliances.manage';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::ACCESS,
            self::DASHBOARD_VIEW,
            self::PLAYERS_VIEW,
            self::PLAYERS_MANAGE,
            self::MISSIONS_MANAGE,
            self::FACTIONS_MANAGE,
            self::SECTORS_MANAGE,
            self::MINES_MANAGE,
            self::SHIPS_MANAGE,
            self::ENCOUNTERS_MANAGE,
            self::WORLD_EVENTS_MANAGE,
            self::ROUNDS_MANAGE,
            self::SETTINGS_MANAGE,
            self::BALANCE_VIEW,
            self::BALANCE_MANAGE,
            self::ECONOMY_MANAGE,
            self::SIMULATION_RUN,
            self::ANALYTICS_VIEW,
            self::RETENTION_VIEW,
            self::SUPPORT_VIEW,
            self::SUPPORT_MANAGE,
            self::MESSAGING_VIEW,
            self::MESSAGING_SEND,
            self::HELP_MANAGE,
            self::CHANGELOG_VIEW,
            self::CHANGELOG_MANAGE,
            self::SUGGESTIONS_VIEW,
            self::SUGGESTIONS_MANAGE,
            self::CONTENT_VIEW,
            self::CONTENT_MANAGE,
            self::LIVEOPS_VIEW,
            self::LIVEOPS_MANAGE,
            self::MARKET_MANAGE,
            self::LOGS_VIEW,
            self::USERS_MANAGE,
            self::RESEARCH_MANAGE,
            self::BUILDINGS_MANAGE,
            self::BATTLES_VIEW,
            self::ALLIANCES_VIEW,
            self::ALLIANCES_MANAGE,
        ];
    }
}
