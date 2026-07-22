<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->withoutVite();
    })
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function canonicalPlayerResources(array $overrides = []): array
{
    return array_merge([
        'iron' => 0,
        'iridium' => 0,
        'uranium' => 0,
        'sulfur' => 0,
        'gas' => 0,
        'electricity' => 0,
    ], $overrides);
}

function battleTestPlayer(string $name = 'Cmd'): \App\Models\User
{
    $user = \App\Models\User::factory()->create(['name' => $name]);
    \App\Models\PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => $name,
        'faction_name' => 'Independent',
        'level' => 1,
        'experience' => 0,
        'current_day' => 1,
    ]);
    \App\Models\PlayerResource::query()->create(array_merge(
        canonicalPlayerResources([
            'electricity' => 1000,
            'iron' => 500,
            'iridium' => 200,
            'gas' => 100,
        ]),
        [
            'user_id' => $user->id,
            'game_round_id' => \App\Models\GameRound::active()?->id,
            'last_synced_at' => now(),
        ]
    ));

    return $user;
}

function battleTestShips(\App\Models\User $user, int $count = 2): void
{
    for ($i = 0; $i < $count; $i++) {
        \App\Models\Ship::query()->create([
            'user_id' => $user->id,
            'name' => 'Hull '.$i,
            'ship_class' => 'Strike Fighter',
            'status' => \App\Enums\ShipStatus::Idle,
            'health' => 100,
            'attack' => 40,
            'defense' => 30,
            'speed' => 20,
            'repair_cost_credits' => 50,
        ]);
    }
}

/**
 * @return array{user: \App\Models\User, round: \App\Models\GameRound, planet: \App\Models\Planet, assignment: \App\Models\RoundPlanetAssignment}
 */
function defenseResearchPlanetSetup(): array
{
    $round = \App\Models\GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Defense Season',
        'start_at' => now()->subDay(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);

    $user = \App\Models\User::factory()->create(['email_verified_at' => now()]);
    \App\Models\PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => $user->name,
        'faction_name' => 'Independent',
        'level' => 5,
        'experience' => 0,
        'current_day' => 1,
    ]);
    \App\Models\PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(['electricity' => 5000, 'iron' => 5000, 'iridium' => 500]),
        ['user_id' => $user->id],
    ));

    $sector = \App\Models\Sector::query()->create([
        'name' => 'Defense Sector',
        'slug' => 'defense-sector-'.uniqid(),
        'description' => 'Test',
        'danger_level' => \App\Enums\SectorDangerLevel::Low,
        'resource_focus' => \App\Enums\SectorResourceFocus::Balanced,
        'min_commander_level' => 1,
        'is_starting_sector' => true,
        'is_active' => true,
    ]);

    $planet = \App\Models\Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'Defense World',
        'slug' => 'defense-world-'.uniqid(),
        'max_players' => 20,
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $assignment = \App\Models\RoundPlanetAssignment::query()->create([
        'user_id' => $user->id,
        'game_round_id' => $round->id,
        'planet_id' => $planet->id,
    ]);

    app(\App\Services\Buildings\PlanetBuildingSlotService::class)->ensureSlots($assignment);

    return compact('user', 'round', 'planet', 'assignment');
}

function fleetStrikeRound(): \App\Models\GameRound
{
    return \App\Models\GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Strike Season',
        'start_at' => now()->subDay(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => \App\Enums\GameRoundStatus::Active->value,
        'is_active' => true,
    ]);
}

function fleetStrikeCommander(): \App\Models\User
{
    $user = \App\Models\User::factory()->create();
    \App\Models\PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => $user->name,
        'faction_name' => 'Independent',
        'level' => 5,
        'experience' => 0,
        'current_day' => 1,
    ]);
    \App\Models\PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(['electricity' => 5000, 'iron' => 5000]),
        ['user_id' => $user->id],
    ));

    return $user;
}

/**
 * @return array<string, mixed>
 */
function fleetStrikeTestSetup(): array
{
    $round = fleetStrikeRound();
    $attacker = fleetStrikeCommander();
    $sector = \App\Models\Sector::query()->create([
        'name' => 'Strike Sector',
        'slug' => 'strike-sector-'.uniqid(),
        'description' => 'Test',
        'danger_level' => \App\Enums\SectorDangerLevel::Low,
        'resource_focus' => \App\Enums\SectorResourceFocus::Balanced,
        'min_commander_level' => 1,
        'is_starting_sector' => true,
        'is_active' => true,
    ]);
    $originPlanet = \App\Models\Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'Origin World',
        'slug' => 'origin-'.uniqid(),
        'max_players' => 20,
        'sort_order' => 0,
        'is_active' => true,
    ]);
    $assignment = \App\Models\RoundPlanetAssignment::query()->create([
        'user_id' => $attacker->id,
        'game_round_id' => $round->id,
        'planet_id' => $originPlanet->id,
    ]);

    $defender = fleetStrikeCommander();
    $targetPlanet = \App\Models\Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'Enemy Colony',
        'slug' => 'enemy-colony-'.uniqid(),
        'max_players' => 20,
        'sort_order' => 1,
        'is_active' => true,
    ]);
    \App\Models\RoundPlanetAssignment::query()->create([
        'user_id' => $defender->id,
        'game_round_id' => $round->id,
        'planet_id' => $targetPlanet->id,
    ]);

    foreach (\App\Services\PlayerSetupService::STARTER_SHIPS as $ship) {
        \App\Models\Ship::query()->create(array_merge($ship, [
            'user_id' => $attacker->id,
            'game_round_id' => $round->id,
            'planet_id' => $originPlanet->id,
        ]));
    }

    app(\App\Services\Fleet\FleetPageService::class)->present($attacker, $assignment);

    $fleetService = app(\App\Services\Fleet\FleetManagementService::class);
    $fleet = $fleetService->createFleet($attacker, $originPlanet, 'Strike Wing');
    $class = \App\Models\Ship::query()->where('user_id', $attacker->id)->inHangar($originPlanet->id)->value('ship_class');
    $assigned = $fleetService->assignShipsToFleet($attacker, $fleet, $class, 1);

    return compact('round', 'attacker', 'defender', 'originPlanet', 'targetPlanet', 'fleet', 'assignment', 'assigned');
}
