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
