<?php

namespace App\Providers;

use App\Http\View\Composers\CommanderHudComposer;
use App\Http\View\Composers\CommanderInboxComposer;
use App\Services\GameTick\GameTickRunner;
use App\Services\Tasks\GameTaskHandlerRegistry;
use App\Services\Tasks\Handlers\DefenseLayerRechargeGameTaskHandler;
use App\Services\Tasks\Handlers\FleetStrikeCombatGameTaskHandler;
use App\Services\Tasks\Handlers\FleetStrikeReturnGameTaskHandler;
use App\Services\Tasks\Handlers\FleetSupportReturnGameTaskHandler;
use App\Services\Tasks\Handlers\FleetSupportTransitGameTaskHandler;
use App\Services\Tasks\Handlers\FleetStrikeGameTaskHandler;
use App\Services\Tasks\Handlers\BuildingGameTaskHandler;
use App\Services\Tasks\Handlers\ResearchGameTaskHandler;
use App\Services\Tasks\Handlers\ShipyardGameTaskHandler;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(GameTaskHandlerRegistry::class, function ($app): GameTaskHandlerRegistry {
            return new GameTaskHandlerRegistry([
                $app->make(ResearchGameTaskHandler::class),
                $app->make(BuildingGameTaskHandler::class),
                $app->make(ShipyardGameTaskHandler::class),
                $app->make(FleetStrikeGameTaskHandler::class),
                $app->make(FleetStrikeCombatGameTaskHandler::class),
                $app->make(FleetStrikeReturnGameTaskHandler::class),
                $app->make(FleetSupportTransitGameTaskHandler::class),
                $app->make(FleetSupportReturnGameTaskHandler::class),
                $app->make(DefenseLayerRechargeGameTaskHandler::class),
            ]);
        });

        $this->app->singleton(GameTickRunner::class, function ($app): GameTickRunner {
            return new GameTickRunner([
                $app->make(\App\Services\GameTick\Processors\DueMissionRunProcessor::class),
                $app->make(\App\Services\GameTick\Processors\WorldEventTickProcessor::class),
                $app->make(\App\Services\GameTick\Processors\TimedQueueTickProcessor::class),
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(\App\Models\Battle::class, \App\Policies\BattlePolicy::class);
        Gate::policy(\App\Models\BattleLog::class, \App\Policies\BattleLogPolicy::class);
        Gate::policy(\App\Models\PlayerMessage::class, \App\Policies\PlayerMessagePolicy::class);

        View::composer('layouts.commander', CommanderHudComposer::class);

        View::composer([
            'layouts.commander',
            'components.commander-sidebar',
            'components.commander-nav',
            'components.commander-systems-bar',
            'components.commander-hud-stack',
        ], CommanderInboxComposer::class);
    }
}
