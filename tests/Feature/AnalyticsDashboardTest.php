<?php

use App\Models\EventLog;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminPermission;
use App\Support\AdminRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('users without analytics permission cannot open dashboard', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('name', 'content_manager')->firstOrFail());

    $this->actingAs($user)->get(route('admin.analytics.index'))->assertForbidden();
});

test('support viewer can open analytics dashboard', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('name', AdminRole::SUPPORT_VIEWER)->firstOrFail());

    $this->actingAs($user)->get(route('admin.analytics.index'))->assertOk();
});

test('analytics counts distinct daily active players from event logs', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::SUPER_ADMIN)->firstOrFail());

    $p1 = User::factory()->create();
    $p2 = User::factory()->create();

    EventLog::query()->create([
        'user_id' => $p1->id,
        'category' => 'mission',
        'title' => 'Test',
        'body' => 'x',
        'happened_at' => now(),
    ]);
    EventLog::query()->create([
        'user_id' => $p2->id,
        'category' => 'mining',
        'title' => 'Test',
        'body' => 'x',
        'happened_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.analytics.index', ['range' => 'today']))
        ->assertOk()
        ->assertSee('2', false);
});

test('analytics permission is registered', function () {
    expect(AdminPermission::all())->toContain(AdminPermission::ANALYTICS_VIEW);
});
