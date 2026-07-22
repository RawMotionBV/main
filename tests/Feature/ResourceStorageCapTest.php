<?php

use App\Models\BuildingDefinition;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\PlanetBuilding;
use App\Models\PlanetBuildingSlot;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use App\Services\Economy\ResourceLedgerService;
use App\Services\Economy\ResourceProductionService;
use App\Support\ResourceMap;
use Carbon\Carbon;
use Database\Seeders\ResourceSiloBuildingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(\App\Services\Balance\GameBalanceService::class)->ensureDefaults();
});

test('resource silo increases all storage caps by flat times level', function () {
    $round = storageActiveRound();
    $user = User::factory()->create();
    $planet = Planet::query()->create([
        'name' => 'Silo World',
        'slug' => 'silo-world',
    ]);

    $assignment = RoundPlanetAssignment::query()->create([
        'user_id' => $user->id,
        'game_round_id' => $round->id,
        'planet_id' => $planet->id,
    ]);

    $this->seed(ResourceSiloBuildingSeeder::class);
    $definition = BuildingDefinition::query()->where('key', ResourceSiloBuildingSeeder::KEY)->firstOrFail();

    $slot = PlanetBuildingSlot::query()->create([
        'round_planet_assignment_id' => $assignment->id,
        'planet_id' => $planet->id,
        'slot_index' => 0,
        'state' => 'occupied',
        'unlocked_at' => now()->subDay(),
    ]);

    PlanetBuilding::query()->create([
        'round_planet_assignment_id' => $assignment->id,
        'planet_id' => $planet->id,
        'planet_building_slot_id' => $slot->id,
        'building_definition_id' => $definition->id,
        'level' => 3,
        'built_at' => now()->subDay(),
    ]);

    $baseCaps = app(\App\Services\Economy\ResourceBalanceCatalog::class)->baseCaps();
    $telemetry = app(ResourceProductionService::class)->telemetryForUser($user, $round);

    foreach (ResourceMap::keys() as $key) {
        expect($telemetry['caps'][$key])->toBe($baseCaps[$key] + (500 * 3));
    }
});

test('ledger credit clamps gains at storage max and discards overflow', function () {
    $round = storageActiveRound();
    $user = User::factory()->create();

    $baseCaps = app(\App\Services\Economy\ResourceBalanceCatalog::class)->baseCaps();
    $ironCap = $baseCaps[ResourceMap::IRON];

    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources([
            ResourceMap::IRON => $ironCap - 10,
            ResourceMap::ELECTRICITY => 50,
        ]),
        [
            'user_id' => $user->id,
            'game_round_id' => $round->id,
            'last_synced_at' => now(),
        ]
    ));

    $resource = app(ResourceLedgerService::class)->credit($user, $round, [
        ResourceMap::IRON => 100,
        ResourceMap::ELECTRICITY => 25,
    ]);

    expect($resource->iron)->toBe($ironCap)
        ->and($resource->electricity)->toBe(75);
});

test('ledger deduct is not blocked by storage caps', function () {
    $round = storageActiveRound();
    $user = User::factory()->create();

    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources([ResourceMap::IRON => 40]),
        [
            'user_id' => $user->id,
            'game_round_id' => $round->id,
            'last_synced_at' => now(),
        ]
    ));

    $resource = app(ResourceLedgerService::class)->deduct($user, $round, [ResourceMap::IRON => 15]);

    expect($resource->iron)->toBe(25);
});

test('commander layout resource bar shows current and max for six resources', function () {
    $round = storageActiveRound();
    $user = User::factory()->create(['email_verified_at' => now()]);

    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => 'Cap Cmd',
        'faction_name' => 'Independent',
        'level' => 1,
        'experience' => 0,
        'current_day' => 1,
    ]);

    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources([
            ResourceMap::IRON => 100,
            ResourceMap::ELECTRICITY => 80,
        ]),
        [
            'user_id' => $user->id,
            'game_round_id' => $round->id,
            'last_synced_at' => now(),
        ]
    ));

    $caps = app(\App\Services\Economy\ResourceBalanceCatalog::class)->baseCaps();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertSuccessful()
        ->assertSee('id="onboarding-resources"', false)
        ->assertSee(number_format($caps[ResourceMap::IRON]), false)
        ->assertSee(__('Iron'), false)
        ->assertSee(__('Electricity'), false);
});

function storageActiveRound(): GameRound
{
    return GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Storage Round',
        'start_at' => Carbon::now()->subDay(),
        'end_at' => Carbon::now()->addWeeks(3),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);
}
