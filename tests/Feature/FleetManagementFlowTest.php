<?php

use App\Models\Fleet;
use App\Models\Ship;
use App\Services\Fleet\FleetManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    app(\App\Services\Balance\GameBalanceService::class)->ensureDefaults();
});

test('commander can create fleet and assign ships from hangar', function () {
    require_once __DIR__.'/PlanetBuildingTest.php';

    $user = buildingTestCommander();
    ['planet' => $planet, 'assignment' => $assignment] = buildingTestPlanetWithAssignment($user);

    foreach (\App\Services\PlayerSetupService::STARTER_SHIPS as $ship) {
        Ship::query()->create(array_merge($ship, [
            'user_id' => $user->id,
            'game_round_id' => $assignment->game_round_id,
        ]));
    }

    app(\App\Services\Fleet\FleetPageService::class)->present($user, $assignment);

    $service = app(FleetManagementService::class);
    $fleet = $service->createFleet($user, $planet, 'Strike Group');

    $class = Ship::query()->where('user_id', $user->id)->inHangar($planet->id)->value('ship_class');
    expect($class)->not->toBeNull();

    $hangarBefore = Ship::query()->where('user_id', $user->id)->inHangar($planet->id)->count();
    $service->assignShipsToFleet($user, $fleet, $class, 1);

    expect(Ship::query()->where('fleet_id', $fleet->id)->count())->toBe(1)
        ->and(Ship::query()->where('user_id', $user->id)->inHangar($planet->id)->count())->toBe($hangarBefore - 1);

    $this->actingAs($user)
        ->get(route('planets.fleets', $planet))
        ->assertOk()
        ->assertSee('Strike Group')
        ->assertSee(__('Planetary hangar'));
});

test('ships can be released back to hangar', function () {
    require_once __DIR__.'/PlanetBuildingTest.php';

    $user = buildingTestCommander();
    ['planet' => $planet, 'assignment' => $assignment] = buildingTestPlanetWithAssignment($user);

    foreach (\App\Services\PlayerSetupService::STARTER_SHIPS as $ship) {
        Ship::query()->create(array_merge($ship, [
            'user_id' => $user->id,
            'game_round_id' => $assignment->game_round_id,
        ]));
    }

    app(\App\Services\Fleet\FleetPageService::class)->present($user, $assignment);

    $service = app(FleetManagementService::class);
    $fleet = $service->createFleet($user, $planet, 'Reserve Alpha');
    $class = Ship::query()->where('user_id', $user->id)->inHangar($planet->id)->value('ship_class');
    $service->assignShipsToFleet($user, $fleet, $class, 1);

    $service->releaseShipsFromFleet($user, $fleet, $class, 1);

    expect(Ship::query()->where('fleet_id', $fleet->id)->count())->toBe(0)
        ->and(Ship::query()->where('user_id', $user->id)->inHangar($planet->id)->where('ship_class', $class)->count())->toBeGreaterThan(0);
});
