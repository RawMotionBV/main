<?php

use App\Enums\GameTaskGroup;
use App\Enums\TimedQueueType;
use App\Services\Tasks\GameTaskHandlerRegistry;
use App\Services\Tasks\Handlers\FleetStrikeGameTaskHandler;
use App\Services\Tasks\Handlers\BuildingGameTaskHandler;
use App\Services\Tasks\Handlers\ResearchGameTaskHandler;
use App\Services\Tasks\Handlers\ShipyardGameTaskHandler;

it('resolves handlers by queue type', function (): void {
    $registry = app(GameTaskHandlerRegistry::class);

    expect($registry->forType(TimedQueueType::Research))
        ->toBeInstanceOf(ResearchGameTaskHandler::class)
        ->and($registry->forType(TimedQueueType::Research)->taskGroup())
        ->toBe(GameTaskGroup::ResearchQueue);

    expect($registry->forType(TimedQueueType::Building))
        ->toBeInstanceOf(BuildingGameTaskHandler::class);

    expect($registry->forType(TimedQueueType::Shipyard))
        ->toBeInstanceOf(ShipyardGameTaskHandler::class);

    expect($registry->forType(TimedQueueType::FleetStrike))
        ->toBeInstanceOf(FleetStrikeGameTaskHandler::class)
        ->and($registry->forType(TimedQueueType::FleetStrike)->taskGroup())
        ->toBe(GameTaskGroup::Combat);
});

it('registers all gameplay queue handlers', function (): void {
    $registry = app(GameTaskHandlerRegistry::class);

    expect($registry->all())->toHaveCount(8);
});
