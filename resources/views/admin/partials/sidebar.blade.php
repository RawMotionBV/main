<aside class="gc-admin-sidebar border-b lg:border-b-0 lg:border-r border-gc-border bg-gc-s1 shrink-0">
    <div class="px-5 py-5 border-b border-gc-border">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
            <x-application-logo class="h-9 w-9 shrink-0 text-gc-accent" />
            <div>
                <p class="gc-label-tactical text-gc-muted">{{ __('Content admin') }}</p>
                <p class="font-tactical text-sm font-semibold text-gc-accent mt-0.5 group-hover:text-gc-accent-hover transition-colors">{{ config('app.name') }}</p>
            </div>
        </a>
    </div>

    <nav class="px-3 py-4 space-y-4 text-sm max-h-[calc(100vh-5rem)] overflow-y-auto" aria-label="{{ __('Admin navigation') }}">
        @can(\App\Support\AdminPermission::DASHBOARD_VIEW)
            <div>
                <p class="gc-admin-nav-group">{{ __('Overview') }}</p>
                <a href="{{ route('admin.dashboard') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.dashboard')])>{{ __('Dashboard') }}</a>
                @can(\App\Support\AdminPermission::PLAYERS_VIEW)
                    <a href="{{ route('admin.players.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.players.*')])>{{ __('Players') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::SUPPORT_VIEW)
                    <a href="{{ route('admin.support.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.support.*')])>{{ __('Support tickets') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::SUGGESTIONS_VIEW)
                    <a href="{{ route('admin.suggestions.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.suggestions.*')])>{{ __('Feature suggestions') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::MESSAGING_VIEW)
                    <a href="{{ route('admin.messaging.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.messaging.*')])>{{ __('Player messaging') }}</a>
                @endcan
            </div>
        @endcan

        @if (
            auth()->user()->can(\App\Support\AdminPermission::MISSIONS_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::FACTIONS_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::SECTORS_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::MINES_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::ENCOUNTERS_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::WORLD_EVENTS_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::SHIPS_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::BUILDINGS_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::HELP_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::CHANGELOG_VIEW)
            || auth()->user()->can(\App\Support\AdminPermission::CONTENT_VIEW)
            || auth()->user()->can(\App\Support\AdminPermission::CONTENT_MANAGE)
        )
            <div>
                <p class="gc-admin-nav-group">{{ __('Content') }}</p>
                @can(\App\Support\AdminPermission::MISSIONS_MANAGE)
                    <a href="{{ route('admin.missions.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.missions.*')])>{{ __('Missions') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::FACTIONS_MANAGE)
                    <a href="{{ route('admin.factions.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.factions.*')])>{{ __('Factions') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::SECTORS_MANAGE)
                    <a href="{{ route('admin.sectors.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.sectors.*')])>{{ __('Sectors') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::MINES_MANAGE)
                    <a href="{{ route('admin.mining-actions.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.mining-actions.*')])>{{ __('Mining ops') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::ENCOUNTERS_MANAGE)
                    <a href="{{ route('admin.encounters.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.encounters.*')])>{{ __('Encounters') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::BATTLES_VIEW)
                    <a href="{{ route('admin.battles.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.battles.*')])>{{ __('Battles') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::WORLD_EVENTS_MANAGE)
                    <a href="{{ route('admin.world-events.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.world-events.*')])>{{ __('World events') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::SHIPS_MANAGE)
                    <a href="{{ route('admin.ship-templates.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.ship-templates.*')])>{{ __('Ship templates') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::BUILDINGS_MANAGE)
                    <a href="{{ route('admin.building-definitions.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.building-definitions.*')])>{{ __('Building definitions') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::HELP_MANAGE)
                    <a href="{{ route('admin.help.articles.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.help.*')])>{{ __('Help center') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::CHANGELOG_VIEW)
                    <a href="{{ route('admin.changelog.releases.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.changelog.*')])>{{ __('Changelog') }}</a>
                @endcan
                @if (auth()->user()->can(\App\Support\AdminPermission::CONTENT_VIEW) || auth()->user()->can(\App\Support\AdminPermission::CONTENT_MANAGE))
                    <a href="{{ route('admin.content-articles.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.content-articles.*')])>{{ __('News & content') }}</a>
                @endif
            </div>
        @endif

        @if (
            auth()->user()->can(\App\Support\AdminPermission::SETTINGS_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::ROUNDS_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::BALANCE_VIEW)
            || auth()->user()->can(\App\Support\AdminPermission::BALANCE_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::ECONOMY_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::MARKET_MANAGE)
            || auth()->user()->can(\App\Support\AdminPermission::ANALYTICS_VIEW)
            || auth()->user()->can(\App\Support\AdminPermission::RETENTION_VIEW)
            || auth()->user()->can(\App\Support\AdminPermission::LIVEOPS_VIEW)
        )
            <div>
                <p class="gc-admin-nav-group">{{ __('Balance & rounds') }}</p>
                @can(\App\Support\AdminPermission::ANALYTICS_VIEW)
                    <a href="{{ route('admin.analytics.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.analytics.*')])>{{ __('Game analytics') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::RETENTION_VIEW)
                    <a href="{{ route('admin.retention.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.retention.*')])>{{ __('Cohorts & retention') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::BALANCE_VIEW)
                    <a href="{{ route('admin.balance.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.balance.index')])>{{ __('Economy & balance') }}</a>
                    <a href="{{ route('admin.timed-queues.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.timed-queues.*')])>{{ __('Timed queues') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::ECONOMY_MANAGE)
                    <a href="{{ route('admin.economy.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.economy.*')])>{{ __('Resource economy') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::MARKET_MANAGE)
                    <a href="{{ route('admin.market.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.market.*')])>{{ __('Resource market') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::BALANCE_MANAGE)
                    <a href="{{ route('admin.balance-settings.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.balance-settings.*')])>{{ __('Combat balance knobs') }}</a>
                    <a href="{{ route('admin.season-points.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.season-points.*')])>{{ __('Season point values') }}</a>
                    <a href="{{ route('admin.season-unlocks.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.season-unlocks.*')])>{{ __('Season unlock trees') }}</a>
                    <a href="{{ route('admin.research-categories.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.research-categories.*')])>{{ __('Research categories') }}</a>
                    <a href="{{ route('admin.research-definitions.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.research-definitions.*')])>{{ __('Research definitions') }}</a>
                    <a href="{{ route('admin.ship-definitions.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.ship-definitions.*')])>{{ __('Ship build definitions') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::SIMULATION_RUN)
                    <a href="{{ route('admin.simulation.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.simulation.*')])>{{ __('Simulation sandbox') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::SETTINGS_MANAGE)
                    <a href="{{ route('admin.game-settings.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.game-settings.*')])>{{ __('Global settings') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::LIVEOPS_VIEW)
                    <a href="{{ route('admin.live-ops.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.live-ops.*')])>{{ __('Live-ops calendar') }}</a>
                @endcan
                @can(\App\Support\AdminPermission::ROUNDS_MANAGE)
                    <a href="{{ route('admin.alliances.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.alliances.*')])>{{ __('Alliances') }}</a>
                    <a href="{{ route('admin.game-rounds.operations') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.game-rounds.operations') || request()->routeIs('admin.game-rounds.rollover*') || request()->routeIs('admin.game-rounds.report-candidate') || request()->routeIs('admin.game-rounds.archive') || request()->routeIs('admin.game-rounds.season-rewards.*')])>{{ __('Season operations') }}</a>
                    <a href="{{ route('admin.season-reports.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.season-reports.*')])>{{ __('Season reports') }}</a>
                    <a href="{{ route('admin.game-rounds.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.game-rounds.index') || request()->routeIs('admin.game-rounds.create') || request()->routeIs('admin.game-rounds.edit')])>{{ __('Game rounds') }}</a>
                @endcan
            </div>
        @endif

        @can(\App\Support\AdminPermission::USERS_MANAGE)
            <div>
                <p class="gc-admin-nav-group">{{ __('Access') }}</p>
                <a href="{{ route('admin.staff.index') }}" @class(['gc-admin-nav-link', 'gc-admin-nav-link--active' => request()->routeIs('admin.staff.*')])>{{ __('Admin users') }}</a>
            </div>
        @endcan

        <div>
            <p class="gc-admin-nav-group">{{ __('App') }}</p>
            <a href="{{ route('dashboard') }}" class="gc-admin-nav-link">{{ __('Player command center') }}</a>
        </div>
    </nav>
</aside>
