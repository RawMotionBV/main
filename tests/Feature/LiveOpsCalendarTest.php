<?php

use App\Enums\LiveOpsCalendarItemStatus;
use App\Enums\LiveOpsCalendarItemType;
use App\Models\AdminAuditLog;
use App\Models\GameRound;
use App\Models\LiveOpsCalendarItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\LiveOps\LiveOpsCalendarService;
use App\Support\AdminPermission;
use App\Support\AdminRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function liveOpsManager(): User
{
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::GAME_ADMIN)->firstOrFail());

    return $admin;
}

test('liveops permissions are registered', function () {
    expect(AdminPermission::all())
        ->toContain(AdminPermission::LIVEOPS_VIEW)
        ->toContain(AdminPermission::LIVEOPS_MANAGE);
});

test('viewer with liveops view can access index but not create', function () {
    $role = Role::query()->create(['name' => 'liveops_viewer_only', 'label' => 'Live ops viewer']);
    $role->permissions()->sync([
        Permission::query()->where('name', AdminPermission::ACCESS)->value('id'),
        Permission::query()->where('name', AdminPermission::DASHBOARD_VIEW)->value('id'),
        Permission::query()->where('name', AdminPermission::LIVEOPS_VIEW)->value('id'),
    ]);

    $admin = User::factory()->create();
    $admin->roles()->attach($role);

    $this->actingAs($admin)->get(route('admin.live-ops.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.live-ops.create'))->assertForbidden();
});

test('game admin can create update and delete calendar items with audit trail', function () {
    $admin = liveOpsManager();

    $this->actingAs($admin)
        ->post(route('admin.live-ops.store'), [
            'title' => 'Season finale maintenance',
            'type' => LiveOpsCalendarItemType::Maintenance->value,
            'status' => LiveOpsCalendarItemStatus::Scheduled->value,
            'start_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'end_at' => now()->addDays(3)->addHours(2)->format('Y-m-d H:i:s'),
            'description' => 'Database migration window',
        ])
        ->assertRedirect();

    $item = LiveOpsCalendarItem::query()->first();
    expect($item)->not->toBeNull()
        ->and($item->created_by_user_id)->toBe($admin->id);

    expect(AdminAuditLog::query()->where('action', 'liveops.create')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->put(route('admin.live-ops.update', $item), [
            'title' => 'Season finale maintenance',
            'type' => LiveOpsCalendarItemType::Maintenance->value,
            'status' => LiveOpsCalendarItemStatus::Active->value,
            'start_at' => $item->start_at->format('Y-m-d H:i:s'),
            'end_at' => $item->end_at->format('Y-m-d H:i:s'),
        ])
        ->assertRedirect();

    expect(AdminAuditLog::query()->where('action', 'liveops.update')->exists())->toBeTrue();
    expect(AdminAuditLog::query()->where('action', 'liveops.status_change')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('admin.live-ops.destroy', $item))
        ->assertRedirect(route('admin.live-ops.index'));

    expect(LiveOpsCalendarItem::query()->count())->toBe(0);
});

test('overlap detection flags intersecting major types', function () {
    LiveOpsCalendarItem::query()->create([
        'title' => 'Maintenance A',
        'type' => LiveOpsCalendarItemType::Maintenance,
        'status' => LiveOpsCalendarItemStatus::Scheduled,
        'start_at' => now()->addDay(),
        'end_at' => now()->addDay()->addHours(4),
        'created_by_user_id' => User::factory()->create()->id,
    ]);
    LiveOpsCalendarItem::query()->create([
        'title' => 'Limited event B',
        'type' => LiveOpsCalendarItemType::LimitedEvent,
        'status' => LiveOpsCalendarItemStatus::Scheduled,
        'start_at' => now()->addDay()->addHours(2),
        'end_at' => now()->addDay()->addHours(6),
        'created_by_user_id' => User::factory()->create()->id,
    ]);

    $service = app(LiveOpsCalendarService::class);
    $data = $service->indexData(['include_past' => true]);

    expect(count($data['overlapWarnings']))->toBe(1);
});

test('internal items are excluded from player visibility scope', function () {
    LiveOpsCalendarItem::query()->create([
        'title' => 'Public patch',
        'type' => LiveOpsCalendarItemType::PatchRelease,
        'status' => LiveOpsCalendarItemStatus::Scheduled,
        'start_at' => now()->addDay(),
        'is_internal' => false,
        'created_by_user_id' => User::factory()->create()->id,
    ]);
    LiveOpsCalendarItem::query()->create([
        'title' => 'Secret planning',
        'type' => LiveOpsCalendarItemType::InternalReminder,
        'status' => LiveOpsCalendarItemStatus::Scheduled,
        'start_at' => now()->addDay(),
        'is_internal' => true,
        'created_by_user_id' => User::factory()->create()->id,
    ]);

    expect(LiveOpsCalendarItem::query()->visibleToPlayers()->count())->toBe(1);
});

test('index suggests round end item when active round has no round_end entry', function () {
    $round = GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Alpha season',
        'start_at' => now()->subWeek(),
        'end_at' => now()->addWeek(),
        'duration_weeks' => 2,
        'status' => 'active',
        'is_active' => true,
    ]);

    $admin = liveOpsManager();

    $this->actingAs($admin)
        ->get(route('admin.live-ops.index'))
        ->assertOk()
        ->assertSee('Create round end item')
        ->assertSee($round->name);

    LiveOpsCalendarItem::query()->create([
        'title' => 'Round end',
        'type' => LiveOpsCalendarItemType::RoundEnd,
        'status' => LiveOpsCalendarItemStatus::Scheduled,
        'start_at' => $round->end_at,
        'game_round_id' => $round->id,
        'created_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.live-ops.index'))
        ->assertOk()
        ->assertDontSee('No round-end calendar item');
});
