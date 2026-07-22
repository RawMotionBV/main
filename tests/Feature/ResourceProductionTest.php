<?php

use App\Exceptions\InsufficientResourcesException;
use App\Models\BuildingDefinition;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\PlanetBuilding;
use App\Models\PlanetBuildingSlot;
use App\Models\PlayerResource;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use App\Services\Economy\ResourceLedgerService;
use App\Services\Economy\ResourceProductionService;
use App\Support\ResourceMap;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(\App\Services\Balance\GameBalanceService::class)->ensureDefaults();
});

test('sync accumulates passive resources from elapsed time', function () {
    $round = activeRound();
    $user = User::factory()->create();
    $service = app(ResourceProductionService::class);

    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(['electricity' => 100]),
        [
            'user_id' => $user->id,
            'game_round_id' => $round->id,
            'last_synced_at' => now()->subHour(),
        ]
    ));

    $telemetry = $service->telemetryForUser($user, $round);
    $resource = $service->syncForUser($user, $round);
    $elapsed = 3600;

    foreach (ResourceMap::fieldMap() as $resourceKey => $field) {
        $start = $resourceKey === 'electricity' ? 100 : 0;
        $cap = (float) $telemetry['caps'][$resourceKey];
        $rate = (float) $telemetry['rates_per_second'][$resourceKey];
        $expected = (int) floor(min($cap > 0 ? $cap : PHP_FLOAT_MAX, $start + ($rate * $elapsed)));

        expect($resource->{$field})->toBe($expected);
    }
});

test('sync caps resources at storage maximum', function () {
    $round = activeRound();
    $user = User::factory()->create();
    $service = app(ResourceProductionService::class);

    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(),
        [
            'user_id' => $user->id,
            'game_round_id' => $round->id,
            'last_synced_at' => now()->subDays(30),
        ]
    ));

    $telemetry = $service->telemetryForUser($user, $round);
    $resource = $service->syncForUser($user, $round);

    foreach (ResourceMap::fieldMap() as $resourceKey => $field) {
        expect($resource->{$field})->toBe((int) $telemetry['caps'][$resourceKey]);
    }
});

test('building effects increase production and storage', function () {
    $round = activeRound();
    $user = User::factory()->create();
    $planet = Planet::query()->create([
        'name' => 'Nova Prime',
        'slug' => 'nova-prime',
    ]);

    RoundPlanetAssignment::query()->create([
        'user_id' => $user->id,
        'game_round_id' => $round->id,
        'planet_id' => $planet->id,
    ]);

    $definition = BuildingDefinition::query()->create([
        'key' => 'iron_foundry',
        'name' => 'Iron Foundry',
        'max_level' => 5,
        'cost_json' => ['levels' => ['1' => ['electricity' => 50]]],
        'build_seconds' => ['1' => 60],
        'prerequisites' => [],
        'effects_json' => [
            ['effect_type' => 'production', 'resource_key' => 'iron', 'flat' => 10, 'percent' => 25],
            ['effect_type' => 'storage', 'resource_key' => 'iron', 'flat' => 200, 'percent' => 0],
        ],
        'is_active' => true,
        'sort_order' => 0,
    ]);

    $assignmentId = RoundPlanetAssignment::query()->where('user_id', $user->id)->where('game_round_id', $round->id)->value('id');

    $slot = PlanetBuildingSlot::query()->create([
        'round_planet_assignment_id' => $assignmentId,
        'planet_id' => $planet->id,
        'slot_index' => 0,
        'state' => 'occupied',
        'unlocked_at' => now()->subDay(),
    ]);

    PlanetBuilding::query()->create([
        'round_planet_assignment_id' => $assignmentId,
        'planet_id' => $planet->id,
        'planet_building_slot_id' => $slot->id,
        'building_definition_id' => $definition->id,
        'level' => 2,
        'built_at' => now()->subDay(),
    ]);

    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(),
        [
            'user_id' => $user->id,
            'game_round_id' => $round->id,
            'last_synced_at' => now()->subHour(),
        ]
    ));

    $resource = app(ResourceProductionService::class)->syncForUser($user, $round);
    $telemetry = app(ResourceProductionService::class)->telemetryForUser($user, $round);

    expect($resource->iron)->toBe(210)
        ->and($telemetry['caps']['iron'])->toBe(2900);
});

test('deduct fails when resources are insufficient', function () {
    $round = activeRound();
    $user = User::factory()->create();

    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(['electricity' => 10]),
        [
            'user_id' => $user->id,
            'game_round_id' => $round->id,
            'last_synced_at' => now(),
        ]
    ));

    expect(fn () => app(ResourceLedgerService::class)->deduct($user, $round, ['electricity' => 20]))
        ->toThrow(InsufficientResourcesException::class);
});

test('legacy cost keys normalize to canonical resources', function () {
    $normalized = ResourceMap::normalizeAmounts(['credits' => 25, 'crystal' => 10, 'iron' => 5]);

    expect($normalized[ResourceMap::ELECTRICITY])->toBe(25)
        ->and($normalized[ResourceMap::IRIDIUM])->toBe(10)
        ->and($normalized[ResourceMap::IRON])->toBe(5);
});

test('legacy aliases mirror canonical mission rewards without double counting', function () {
    $withLegacy = ResourceMap::withLegacyAliases(['credits' => 40, 'crystal' => 8, 'iron' => 12, 'gas' => 3]);

    expect($withLegacy['credits'])->toBe(40)
        ->and($withLegacy['crystal'])->toBe(8)
        ->and(ResourceMap::normalizeAmounts($withLegacy)[ResourceMap::ELECTRICITY])->toBe(40)
        ->and(ResourceMap::normalizeAmounts($withLegacy)[ResourceMap::IRIDIUM])->toBe(8);
});

function activeRound(): GameRound
{
    return GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Round 1',
        'start_at' => Carbon::now()->subDay(),
        'end_at' => Carbon::now()->addWeeks(3),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);
}
