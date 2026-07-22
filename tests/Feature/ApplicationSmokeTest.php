<?php

use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    app(\App\Services\Balance\GameBalanceService::class)->ensureDefaults();
});

function smokePlayer(): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => 'Smoke Cmd',
        'faction_name' => 'Independent',
        'level' => 1,
        'experience' => 0,
        'current_day' => 1,
    ]);
    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(['electricity' => 100, 'iron' => 50, 'iridium' => 25, 'gas' => 10]),
        ['user_id' => $user->id, 'last_synced_at' => now()]
    ));

    if (\App\Models\GameRound::active()) {
        app(\App\Services\War\SoloPlanetAssignmentService::class)->ensureAssigned($user);
    }

    return $user;
}

test('primary player GET routes render without server error', function (string $uri) {
    $user = smokePlayer();

    $this->actingAs($user)
        ->get($uri)
        ->assertSuccessful();
})->with([
    '/dashboard',
    '/sectors',
    '/market',
    '/alliances',
    '/diplomacy',
    '/combat',
    '/war',
    '/battles',
    '/leaderboards',
    '/inbox',
    '/changelog',
    '/research',
    '/shipyard',
    '/fleets',
    '/attack',
    '/fleet-support',
    '/buildings',
    '/season/progress',
    '/support',
    '/suggestions',
    '/help',
    '/news',
]);

test('marketing home is public', function () {
    $this->get('/')->assertSuccessful();
});

test('admin dashboard loads for super admin', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->roles()->attach(Role::query()->where('name', AdminRole::SUPER_ADMIN)->firstOrFail());

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertSuccessful();

    $this->actingAs($admin)
        ->get(route('admin.balance-settings.index'))
        ->assertSuccessful();
});
