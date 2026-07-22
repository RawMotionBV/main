<?php

use App\Models\Role;
use App\Models\User;
use App\Support\AdminRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('players cannot access admin', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

test('super admin can view dashboard', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('name', AdminRole::SUPER_ADMIN)->firstOrFail());

    $this->actingAs($user)->get('/admin')->assertOk();
});

test('balance manager can open economy dashboard', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('name', AdminRole::BALANCE_MANAGER)->firstOrFail());

    $this->actingAs($user)->get(route('admin.balance.index'))->assertOk();
});

test('balance manager can run simulation', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('name', AdminRole::BALANCE_MANAGER)->firstOrFail());

    $this->actingAs($user)->get(route('admin.simulation.index'))->assertOk();
});

test('content manager cannot open global settings', function () {
    $user = User::factory()->create();
    $role = Role::query()->where('name', 'content_manager')->firstOrFail();
    $user->roles()->attach($role);

    $this->actingAs($user)
        ->get(route('admin.game-settings.index'))
        ->assertForbidden();
});
