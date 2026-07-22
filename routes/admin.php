<?php

use App\Http\Controllers\Admin\ChangelogReleaseController;
use App\Http\Controllers\Admin\ContentArticleController;
use App\Http\Controllers\Admin\AllianceAdminController;
use App\Http\Controllers\Admin\AnalyticsDashboardController;
use App\Http\Controllers\Admin\BattleAdminController;
use App\Http\Controllers\Admin\HelpCenterAdminController;
use App\Http\Controllers\Admin\BalanceDashboardController;
use App\Http\Controllers\Admin\BalanceSettingsController;
use App\Http\Controllers\Admin\BuildingDefinitionController;
use App\Http\Controllers\Admin\MessageCampaignController;
use App\Http\Controllers\Admin\RetentionDashboardController;
use App\Http\Controllers\Admin\SimulationController;
use App\Http\Controllers\Admin\SupportTicketAdminController;
use App\Http\Controllers\Admin\FeatureSuggestionAdminController;
use App\Http\Controllers\Admin\AdminImportExportController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminPlayerActionController;
use App\Http\Controllers\Admin\AdminPlayerController;
use App\Http\Controllers\Admin\AdminStaffController;
use App\Http\Controllers\Admin\EncounterController;
use App\Http\Controllers\Admin\FactionController;
use App\Http\Controllers\Admin\GameRoundController;
use App\Http\Controllers\Admin\LiveOpsCalendarController;
use App\Http\Controllers\Admin\MarketAdminController;
use App\Http\Controllers\Admin\GameRoundRolloverController;
use App\Http\Controllers\Admin\GameSettingController;
use App\Http\Controllers\Admin\MiningActionController;
use App\Http\Controllers\Admin\MissionController;
use App\Http\Controllers\Admin\ResourceBalanceController;
use App\Http\Controllers\Admin\ResearchCategoryAdminController;
use App\Http\Controllers\Admin\ResearchDefinitionAdminController;
use App\Http\Controllers\Admin\SeasonEntityPointAdminController;
use App\Http\Controllers\Admin\SeasonUnlockTreeAdminController;
use App\Http\Controllers\Admin\SectorController;
use App\Http\Controllers\Admin\ShipDefinitionAdminController;
use App\Http\Controllers\Admin\ShipTemplateController;
use App\Http\Controllers\Admin\TimedQueueAdminController;
use App\Http\Controllers\Admin\WorldEventController;
use App\Support\AdminPermission;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::middleware('permission:'.AdminPermission::DASHBOARD_VIEW)
            ->get('/', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        Route::middleware('permission:'.AdminPermission::BALANCE_VIEW)
            ->get('/balance', [BalanceDashboardController::class, 'index'])
            ->name('balance.index');

        Route::middleware('permission:'.AdminPermission::BALANCE_VIEW)->group(function () {
            Route::get('/timed-queues', [TimedQueueAdminController::class, 'index'])->name('timed-queues.index');
            Route::post('/timed-queues/{timedQueueItem}/force-complete', [TimedQueueAdminController::class, 'forceComplete'])
                ->name('timed-queues.force-complete');
            Route::post('/timed-queues/{timedQueueItem}/cancel', [TimedQueueAdminController::class, 'cancel'])
                ->name('timed-queues.cancel');
        });

        Route::middleware('permission:'.AdminPermission::ECONOMY_MANAGE)->group(function () {
            Route::get('/economy', [ResourceBalanceController::class, 'index'])->name('economy.index');
            Route::put('/economy', [ResourceBalanceController::class, 'update'])->name('economy.update');
        });

        Route::middleware('permission:'.AdminPermission::MARKET_MANAGE)->group(function () {
            Route::get('/market', [MarketAdminController::class, 'index'])->name('market.index');
            Route::put('/market', [MarketAdminController::class, 'update'])->name('market.update');
        });

        Route::middleware('permission:'.AdminPermission::BALANCE_MANAGE)->group(function () {
            Route::get('/balance/settings', [BalanceSettingsController::class, 'index'])->name('balance-settings.index');
            Route::put('/balance/settings', [BalanceSettingsController::class, 'update'])->name('balance-settings.update');
            Route::match(['get', 'post'], '/balance/settings/simulate', [BalanceSettingsController::class, 'simulate'])
                ->name('balance-settings.simulate');
            Route::resource('research-categories', ResearchCategoryAdminController::class)->except(['show']);
            Route::resource('research-definitions', ResearchDefinitionAdminController::class)->except(['show']);
            Route::resource('ship-definitions', ShipDefinitionAdminController::class)->except(['show']);
            Route::get('/season/points', [SeasonEntityPointAdminController::class, 'index'])->name('season-points.index');
            Route::post('/season/points', [SeasonEntityPointAdminController::class, 'store'])->name('season-points.store');
            Route::put('/season/points/{seasonEntityPoint}', [SeasonEntityPointAdminController::class, 'update'])->name('season-points.update');
            Route::delete('/season/points/{seasonEntityPoint}', [SeasonEntityPointAdminController::class, 'destroy'])->name('season-points.destroy');
            Route::get('/season/unlocks', [SeasonUnlockTreeAdminController::class, 'index'])->name('season-unlocks.index');
            Route::post('/season/unlocks', [SeasonUnlockTreeAdminController::class, 'store'])->name('season-unlocks.store');
            Route::get('/season/unlocks/{seasonUnlockTree}/edit', [SeasonUnlockTreeAdminController::class, 'edit'])->name('season-unlocks.edit');
            Route::post('/season/unlocks/{seasonUnlockTree}/nodes', [SeasonUnlockTreeAdminController::class, 'storeNode'])->name('season-unlocks.nodes.store');
            Route::delete('/season/unlock-nodes/{seasonUnlockNode}', [SeasonUnlockTreeAdminController::class, 'destroyNode'])->name('season-unlocks.nodes.destroy');
        });

        Route::middleware('permission:'.AdminPermission::BUILDINGS_MANAGE)->group(function () {
            Route::resource('building-definitions', BuildingDefinitionController::class)->except(['show']);
        });

        Route::middleware('permission:'.AdminPermission::ANALYTICS_VIEW)
            ->get('/analytics', [AnalyticsDashboardController::class, 'index'])
            ->name('analytics.index');

        Route::middleware('permission:'.AdminPermission::RETENTION_VIEW)
            ->get('/retention', [RetentionDashboardController::class, 'index'])
            ->name('retention.index');

        Route::middleware('permission:'.AdminPermission::LIVEOPS_VIEW)->group(function () {
            Route::get('/live-ops', [LiveOpsCalendarController::class, 'index'])->name('live-ops.index');
        });

        Route::middleware('permission:'.AdminPermission::LIVEOPS_MANAGE)->group(function () {
            Route::get('/live-ops/create', [LiveOpsCalendarController::class, 'create'])->name('live-ops.create');
            Route::post('/live-ops', [LiveOpsCalendarController::class, 'store'])->name('live-ops.store');
            Route::get('/live-ops/{liveOpsCalendarItem}/edit', [LiveOpsCalendarController::class, 'edit'])->name('live-ops.edit');
            Route::put('/live-ops/{liveOpsCalendarItem}', [LiveOpsCalendarController::class, 'update'])->name('live-ops.update');
            Route::delete('/live-ops/{liveOpsCalendarItem}', [LiveOpsCalendarController::class, 'destroy'])->name('live-ops.destroy');
        });

        Route::middleware('permission:'.AdminPermission::LIVEOPS_VIEW)
            ->get('/live-ops/{liveOpsCalendarItem}', [LiveOpsCalendarController::class, 'show'])
            ->name('live-ops.show');

        Route::middleware('permission:'.AdminPermission::ALLIANCES_VIEW)->group(function () {
            Route::get('/alliances', [AllianceAdminController::class, 'index'])->name('alliances.index');
            Route::get('/alliances/{alliance}', [AllianceAdminController::class, 'show'])->name('alliances.show');
        });

        Route::middleware('permission:'.AdminPermission::ALLIANCES_MANAGE)->group(function () {
            Route::post('/alliances/activations/{activation}/mark-paid', [AllianceAdminController::class, 'markActivationPaid'])
                ->name('alliances.activations.mark-paid');
            Route::post('/alliances/players/{user}/adjust-points', [AllianceAdminController::class, 'adjustPoints'])
                ->name('alliances.players.adjust-points');
        });

        Route::middleware('permission:'.AdminPermission::SUPPORT_VIEW)
            ->get('/support', [SupportTicketAdminController::class, 'index'])
            ->name('support.index');
        Route::middleware('permission:'.AdminPermission::SUPPORT_VIEW)
            ->get('/support/{supportTicket}', [SupportTicketAdminController::class, 'show'])
            ->name('support.show');
        Route::middleware('permission:'.AdminPermission::SUPPORT_MANAGE)
            ->put('/support/{supportTicket}', [SupportTicketAdminController::class, 'update'])
            ->name('support.update');

        Route::middleware('permission:'.AdminPermission::SUGGESTIONS_VIEW)
            ->get('/suggestions', [FeatureSuggestionAdminController::class, 'index'])
            ->name('suggestions.index');
        Route::middleware('permission:'.AdminPermission::SUGGESTIONS_VIEW)
            ->get('/suggestions/{featureSuggestion:id}', [FeatureSuggestionAdminController::class, 'show'])
            ->name('suggestions.show');
        Route::middleware('permission:'.AdminPermission::SUGGESTIONS_MANAGE)
            ->put('/suggestions/{featureSuggestion:id}', [FeatureSuggestionAdminController::class, 'update'])
            ->name('suggestions.update');
        Route::middleware('permission:'.AdminPermission::SUGGESTIONS_MANAGE)
            ->post('/suggestions/{featureSuggestion:id}/hide', [FeatureSuggestionAdminController::class, 'hide'])
            ->name('suggestions.hide');

        Route::middleware('permission:'.AdminPermission::MESSAGING_VIEW)
            ->get('/messaging', [MessageCampaignController::class, 'index'])
            ->name('messaging.index');
        Route::middleware('permission:'.AdminPermission::MESSAGING_SEND)
            ->get('/messaging/create', [MessageCampaignController::class, 'create'])
            ->name('messaging.create');
        Route::middleware('permission:'.AdminPermission::MESSAGING_SEND)
            ->post('/messaging', [MessageCampaignController::class, 'store'])
            ->name('messaging.store');

        Route::middleware('permission:'.AdminPermission::SIMULATION_RUN)->group(function () {
            Route::get('/simulation', [SimulationController::class, 'index'])->name('simulation.index');
            Route::post('/simulation', [SimulationController::class, 'run'])->name('simulation.run');
            Route::get('/simulation/snapshots/{snapshot}', [SimulationController::class, 'load'])->name('simulation.load');
        });

        Route::middleware('permission:'.AdminPermission::PLAYERS_VIEW)->group(function () {
            Route::get('/players', [AdminPlayerController::class, 'index'])->name('players.index');
            Route::get('/players/{user}', [AdminPlayerController::class, 'show'])->name('players.show');
        });

        Route::middleware('permission:'.AdminPermission::PLAYERS_MANAGE)->group(function () {
            Route::post('/players/{user}/grant-resources', [AdminPlayerActionController::class, 'grantResources'])
                ->name('players.grant-resources');
            Route::post('/players/{user}/reset-resources', [AdminPlayerActionController::class, 'resetResources'])
                ->name('players.reset-resources');
            Route::post('/players/{user}/repair-ships', [AdminPlayerActionController::class, 'repairShips'])
                ->name('players.repair-ships');
            Route::post('/players/{user}/clear-missions', [AdminPlayerActionController::class, 'clearMissions'])
                ->name('players.clear-missions');
            Route::post('/players/{user}/move-sector', [AdminPlayerActionController::class, 'moveSector'])
                ->name('players.move-sector');
        });

        Route::middleware('permission:'.AdminPermission::MISSIONS_MANAGE)
            ->resource('missions', MissionController::class)
            ->except(['show']);

        Route::middleware('permission:'.AdminPermission::FACTIONS_MANAGE)
            ->resource('factions', FactionController::class)
            ->except(['show']);

        Route::middleware('permission:'.AdminPermission::SECTORS_MANAGE)
            ->resource('sectors', SectorController::class)
            ->except(['show']);

        Route::middleware('permission:'.AdminPermission::ENCOUNTERS_MANAGE)
            ->resource('encounters', EncounterController::class)
            ->except(['show']);

        Route::middleware('permission:'.AdminPermission::BATTLES_VIEW)->group(function () {
            Route::get('battles', [BattleAdminController::class, 'index'])->name('battles.index');
            Route::get('battles/{battle}', [BattleAdminController::class, 'show'])->name('battles.show');
        });

        Route::middleware('permission:'.AdminPermission::WORLD_EVENTS_MANAGE)
            ->resource('world-events', WorldEventController::class)
            ->except(['show']);

        Route::middleware(['game-admin-tables'])->group(function () {
            Route::middleware('permission:'.AdminPermission::MINES_MANAGE)
                ->resource('mining-actions', MiningActionController::class)
                ->except(['show']);

            Route::middleware('permission:'.AdminPermission::SHIPS_MANAGE)
                ->resource('ship-templates', ShipTemplateController::class)
                ->except(['show']);

            Route::middleware('permission:'.AdminPermission::ROUNDS_MANAGE)->group(function () {
                Route::get('alliances', [AllianceAdminController::class, 'index'])->name('alliances.index');
                Route::get('alliances/{alliance}', [AllianceAdminController::class, 'show'])->name('alliances.show');
                Route::post('game-rounds/{gameRound}/alliances/unlock-roster', [AllianceAdminController::class, 'unlockMembership'])
                    ->name('game-rounds.alliances.unlock-roster');
                Route::post('game-rounds/{gameRound}/alliances/sync-season', [AllianceAdminController::class, 'syncSeasonPhase'])
                    ->name('game-rounds.alliances.sync-season');
                Route::get('season-reports', [GameRoundRolloverController::class, 'reports'])
                    ->name('season-reports.index');
                Route::get('game-rounds/operations', [GameRoundRolloverController::class, 'operations'])
                    ->name('game-rounds.operations');
                Route::get('game-rounds/{gameRound}/report-candidate', [GameRoundRolloverController::class, 'candidate'])
                    ->name('game-rounds.report-candidate');
                Route::get('game-rounds/{gameRound}/rollover', [GameRoundRolloverController::class, 'preview'])
                    ->name('game-rounds.rollover');
                Route::post('game-rounds/{gameRound}/rollover', [GameRoundRolloverController::class, 'execute'])
                    ->name('game-rounds.rollover.execute');
                Route::get('game-rounds/{gameRound}/archive', [GameRoundRolloverController::class, 'archive'])
                    ->name('game-rounds.archive');
                Route::post('game-rounds/{gameRound}/season-rewards', [GameRoundRolloverController::class, 'assignRewards'])
                    ->name('game-rounds.season-rewards.assign');
                Route::resource('game-rounds', GameRoundController::class)->except(['show']);
            });

            Route::middleware('permission:'.AdminPermission::SETTINGS_MANAGE)->group(function () {
                Route::get('game-settings', [GameSettingController::class, 'index'])->name('game-settings.index');
                Route::put('game-settings', [GameSettingController::class, 'update'])->name('game-settings.update');
            });
        });

        Route::middleware('permission:'.AdminPermission::USERS_MANAGE)->group(function () {
            Route::get('staff', [AdminStaffController::class, 'index'])->name('staff.index');
            Route::get('staff/{user}/edit', [AdminStaffController::class, 'edit'])->name('staff.edit');
            Route::put('staff/{user}', [AdminStaffController::class, 'update'])->name('staff.update');
        });

        Route::middleware('permission:'.AdminPermission::CONTENT_VIEW)
            ->get('content-articles', [ContentArticleController::class, 'index'])
            ->name('content-articles.index');

        Route::middleware('permission:'.AdminPermission::CONTENT_MANAGE)
            ->resource('content-articles', ContentArticleController::class)
            ->except(['index', 'show']);

        Route::prefix('changelog/releases')->name('changelog.releases.')->group(function () {
            Route::middleware('permission:'.AdminPermission::CHANGELOG_VIEW)
                ->get('/', [ChangelogReleaseController::class, 'index'])
                ->name('index');
            Route::middleware('permission:'.AdminPermission::CHANGELOG_MANAGE)
                ->get('/create', [ChangelogReleaseController::class, 'create'])
                ->name('create');
            Route::middleware('permission:'.AdminPermission::CHANGELOG_MANAGE)
                ->post('/', [ChangelogReleaseController::class, 'store'])
                ->name('store');
            Route::middleware('permission:'.AdminPermission::CHANGELOG_VIEW)
                ->get('/{changelogRelease}/edit', [ChangelogReleaseController::class, 'edit'])
                ->name('edit');
            Route::middleware('permission:'.AdminPermission::CHANGELOG_MANAGE)
                ->put('/{changelogRelease}', [ChangelogReleaseController::class, 'update'])
                ->name('update');
            Route::middleware('permission:'.AdminPermission::CHANGELOG_MANAGE)
                ->post('/{changelogRelease}/publish', [ChangelogReleaseController::class, 'publish'])
                ->name('publish');
            Route::middleware('permission:'.AdminPermission::CHANGELOG_MANAGE)
                ->delete('/{changelogRelease}', [ChangelogReleaseController::class, 'destroy'])
                ->name('destroy');
        });

        Route::middleware('permission:'.AdminPermission::HELP_MANAGE)->prefix('help')->name('help.')->group(function () {
            Route::get('/categories', [HelpCenterAdminController::class, 'categoriesIndex'])->name('categories.index');
            Route::get('/categories/create', [HelpCenterAdminController::class, 'categoriesCreate'])->name('categories.create');
            Route::post('/categories', [HelpCenterAdminController::class, 'categoriesStore'])->name('categories.store');
            Route::get('/categories/{helpCategory}/edit', [HelpCenterAdminController::class, 'categoriesEdit'])->name('categories.edit');
            Route::put('/categories/{helpCategory}', [HelpCenterAdminController::class, 'categoriesUpdate'])->name('categories.update');
            Route::delete('/categories/{helpCategory}', [HelpCenterAdminController::class, 'categoriesDestroy'])->name('categories.destroy');

            Route::get('/articles', [HelpCenterAdminController::class, 'articlesIndex'])->name('articles.index');
            Route::get('/articles/create', [HelpCenterAdminController::class, 'articlesCreate'])->name('articles.create');
            Route::post('/articles', [HelpCenterAdminController::class, 'articlesStore'])->name('articles.store');
            Route::get('/articles/{helpArticle}/edit', [HelpCenterAdminController::class, 'articlesEdit'])->name('articles.edit');
            Route::put('/articles/{helpArticle}', [HelpCenterAdminController::class, 'articlesUpdate'])->name('articles.update');
            Route::delete('/articles/{helpArticle}', [HelpCenterAdminController::class, 'articlesDestroy'])->name('articles.destroy');
        });

        Route::prefix('import-export')->name('import-export.')->group(function () {
            Route::get('{module}', [AdminImportExportController::class, 'show'])->name('show');
            Route::get('{module}/export', [AdminImportExportController::class, 'export'])->name('export');
            Route::get('{module}/template', [AdminImportExportController::class, 'template'])->name('template');
            Route::post('{module}', [AdminImportExportController::class, 'import'])->name('import');
        });
    });
