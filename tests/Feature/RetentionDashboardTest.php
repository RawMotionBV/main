<?php

use App\Models\EventLog;
use App\Models\GameRound;
use App\Models\PlayerProfile;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminPermission;
use App\Support\AdminRole;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-07-21 10:00:00');
    $this->seed(RolesAndPermissionsSeeder::class);
});

afterEach(function () {
    Carbon::setTestNow();
});

test('users without retention permission cannot open dashboard', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('name', AdminRole::CONTENT_MANAGER)->firstOrFail());

    $this->actingAs($user)->get(route('admin.retention.index'))->assertForbidden();
});

test('support viewer can open retention dashboard', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('name', AdminRole::SUPPORT_VIEWER)->firstOrFail());

    $this->actingAs($user)->get(route('admin.retention.index'))->assertOk();
});

test('retention dashboard shows d1 retention from activity cohorts', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::SUPER_ADMIN)->firstOrFail());

    $u1 = User::factory()->create();
    $u2 = User::factory()->create();

    PlayerProfile::query()->create([
        'user_id' => $u1->id,
        'commander_name' => 'Alpha',
        'faction_name' => 'Independent',
        'level' => 1,
        'current_day' => 1,
        'experience' => 0,
    ]);
    PlayerProfile::query()->create([
        'user_id' => $u2->id,
        'commander_name' => 'Beta',
        'faction_name' => 'Independent',
        'level' => 1,
        'current_day' => 1,
        'experience' => 0,
    ]);

    EventLog::query()->create([
        'user_id' => $u1->id,
        'category' => 'mission',
        'title' => 'Mission started',
        'body' => 'x',
        'happened_at' => Carbon::parse('2026-07-10 12:00:00'),
    ]);
    EventLog::query()->create([
        'user_id' => $u2->id,
        'category' => 'mining',
        'title' => 'Mining operation complete',
        'body' => 'x',
        'happened_at' => Carbon::parse('2026-07-10 15:00:00'),
    ]);
    EventLog::query()->create([
        'user_id' => $u1->id,
        'category' => 'mission',
        'title' => 'Mission started',
        'body' => 'x',
        'happened_at' => Carbon::parse('2026-07-11 10:00:00'),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.retention.index', [
            'from' => '2026-07-01',
            'to' => '2026-07-21',
            'segment' => 'all',
        ]))
        ->assertOk()
        ->assertSee('50%', false)
        ->assertSee('1/2', false);
});

test('retention permission is registered', function () {
    expect(AdminPermission::all())->toContain(AdminPermission::RETENTION_VIEW);
});

test('current round retention page can render with active round', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::SUPER_ADMIN)->firstOrFail());

    GameRound::query()->create([
        'sequence' => 4,
        'name' => 'Season 4',
        'start_at' => Carbon::parse('2026-07-01 00:00:00'),
        'end_at' => Carbon::parse('2026-07-29 00:00:00'),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);

    $this->actingAs($admin)->get(route('admin.retention.index'))->assertOk()->assertSee('Current round retention');
});
