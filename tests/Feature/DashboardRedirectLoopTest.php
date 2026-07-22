<?php

namespace Tests\Feature;

use App\Models\GameRound;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('dashboard loads when active round has no assignable planets', function () {
    GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Empty Round',
        'start_at' => now(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);

    $user = User::factory()->create(['email_verified_at' => now()]);
    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => 'Test',
        'faction_name' => 'Independent',
        'level' => 1,
        'experience' => 0,
        'current_day' => 1,
    ]);
    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(['electricity' => 100, 'iron' => 0]),
        ['user_id' => $user->id]
    ));

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertSuccessful();
});
