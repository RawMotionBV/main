<?php

use App\Enums\PlanetBuildingSlotState;
use App\Enums\SectorDangerLevel;
use App\Enums\SectorResourceFocus;
use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\BuildingDefinition;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\PlanetBuilding;
use App\Models\PlanetBuildingSlot;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\Role;
use App\Models\RoundPlanetAssignment;
use App\Models\Sector;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Balance\GameBalanceService;
use App\Services\Buildings\PlanetBuildingQueueService;
use App\Services\Buildings\PlanetBuildingSlotService;
use App\Services\Queues\TimedQueueService;
use App\Support\AdminPermission;
use App\Support\AdminRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    app(GameBalanceService::class)->ensureDefaults();
});

function buildingTestRound(): GameRound
{
    return GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Build Season',
        'start_at' => now()->subDay(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);
}

function buildingTestCommander(): User
{
    $user = User::factory()->create();
    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => $user->name,
        'faction_name' => 'Independent',
        'level' => 3,
        'experience' => 0,
        'current_day' => 1,
    ]);
    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources([
            'electricity' => 5000,
            'iron' => 5000,
            'iridium' => 5000,
            'gas' => 5000,
        ]),
        ['user_id' => $user->id]
    ));

    return $user;
}

function buildingTestPlanetWithAssignment(User $user, ?GameRound $round = null): array
{
    $round ??= buildingTestRound();
    $sector = Sector::query()->create([
        'name' => 'Test Sector',
        'slug' => 'test-sector-'.uniqid(),
        'description' => 'Test',
        'danger_level' => SectorDangerLevel::Low,
        'resource_focus' => SectorResourceFocus::Balanced,
        'min_commander_level' => 1,
        'is_starting_sector' => true,
        'is_active' => true,
    ]);
    $planet = Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'Test Planet',
        'slug' => 'test-planet-'.uniqid(),
        'max_players' => 20,
        'sort_order' => 0,
        'is_active' => true,
    ]);
    $assignment = RoundPlanetAssignment::query()->create([
        'user_id' => $user->id,
        'game_round_id' => $round->id,
        'planet_id' => $planet->id,
    ]);

    return compact('round', 'planet', 'assignment', 'sector');
}

function buildingTestDefinition(string $key = 'solar_plant'): BuildingDefinition
{
    return BuildingDefinition::query()->create([
        'key' => $key,
        'name' => 'Solar Plant',
        'description' => 'Generates power',
        'max_level' => 3,
        'cost_json' => [
            'levels' => [
                '1' => ['electricity' => 100, 'iron' => 50],
                '2' => ['electricity' => 200, 'iron' => 100],
            ],
        ],
        'build_seconds' => ['1' => 2, '2' => 2],
        'prerequisites' => [],
        'effects_json' => [
            ['effect_type' => 'production', 'resource_key' => 'iron', 'flat' => 0, 'percent' => 5],
        ],
        'is_active' => true,
        'sort_order' => 0,
    ]);
}

test('planet slots initialize from balance defaults', function () {
    $user = buildingTestCommander();
    ['assignment' => $assignment] = buildingTestPlanetWithAssignment($user);

    $slots = app(PlanetBuildingSlotService::class)->ensureSlots($assignment);

    expect($slots)->toHaveCount(6);
    expect(collect($slots)->where('state', PlanetBuildingSlotState::Empty)->count())->toBe(4);
    expect(collect($slots)->where('state', PlanetBuildingSlotState::Locked)->count())->toBe(2);
});

test('construct deducts resources and completes into planet building', function () {
    $user = buildingTestCommander();
    ['planet' => $planet, 'assignment' => $assignment] = buildingTestPlanetWithAssignment($user);
    $definition = buildingTestDefinition();

    $slotService = app(PlanetBuildingSlotService::class);
    $slots = $slotService->ensureSlots($assignment);
    $emptySlot = collect($slots)->first(fn ($s) => $s->state === PlanetBuildingSlotState::Empty);

    $queue = app(PlanetBuildingQueueService::class);
    $item = $queue->enqueueConstruct($user, $assignment, $emptySlot, $definition);

    expect($item->status)->toBe(TimedQueueStatus::Active);
    expect($user->playerResource->fresh()->electricity)->toBe(4900);

    $item->update(['completes_at' => now()->subSecond()]);
    app(TimedQueueService::class)->syncForUser($user);

    $building = PlanetBuilding::query()->where('planet_building_slot_id', $emptySlot->id)->first();
    expect($building)->not->toBeNull();
    expect($building->level)->toBe(1);
    expect($emptySlot->fresh()->state)->toBe(PlanetBuildingSlotState::Occupied);
});

test('cancel queued building refunds snapshot costs', function () {
    $user = buildingTestCommander();
    ['assignment' => $assignment] = buildingTestPlanetWithAssignment($user);
    $definition = buildingTestDefinition('mine');

    $slotService = app(PlanetBuildingSlotService::class);
    $slots = $slotService->ensureSlots($assignment);
    $emptySlot = collect($slots)->first(fn ($s) => $s->state === PlanetBuildingSlotState::Empty);

    $queue = app(PlanetBuildingQueueService::class);
    $first = $queue->enqueueConstruct($user, $assignment, $emptySlot, $definition);
    $first->update(['completes_at' => now()->addHour()]);

    $secondDefinition = buildingTestDefinition('refinery');
    $secondSlot = collect($slots)->first(fn ($s) => $s->id !== $emptySlot->id && $s->state === PlanetBuildingSlotState::Empty);
    $queued = $queue->enqueueConstruct($user, $assignment, $secondSlot, $secondDefinition);

    expect($queued->status)->toBe(TimedQueueStatus::Queued);

    $queue->cancelQueued($user, $queued);

    expect($user->playerResource->fresh()->electricity)->toBe(5000 - 100);
    expect($queued->fresh()->status)->toBe(TimedQueueStatus::Cancelled);
});

test('only one building type per planet', function () {
    $user = buildingTestCommander();
    ['assignment' => $assignment] = buildingTestPlanetWithAssignment($user);
    $definition = buildingTestDefinition();

    $slotService = app(PlanetBuildingSlotService::class);
    $slots = $slotService->ensureSlots($assignment);
    $slotA = $slots[0];
    $slotB = $slots[1];

    $queue = app(PlanetBuildingQueueService::class);
    $queue->enqueueConstruct($user, $assignment, $slotA, $definition);

    $item = TimedQueueItem::query()->where('user_id', $user->id)->first();
    $item->update(['completes_at' => now()->subSecond()]);
    app(TimedQueueService::class)->syncForUser($user);

    expect(fn () => $queue->enqueueConstruct($user, $assignment, $slotB, $definition))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});

test('buildings page loads for assigned commander', function () {
    $user = buildingTestCommander();
    ['planet' => $planet] = buildingTestPlanetWithAssignment($user);
    buildingTestDefinition();

    $this->actingAs($user)
        ->get(route('planets.buildings', $planet))
        ->assertOk()
        ->assertSee('Solar Plant');
});

test('admin buildings routes require permission', function () {
    $user = buildingTestCommander();

    $this->actingAs($user)
        ->get(route('admin.building-definitions.index'))
        ->assertForbidden();
});

test('super admin role includes buildings manage permission', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $role = Role::query()->where('name', AdminRole::SUPER_ADMIN)->firstOrFail();
    $permission = \App\Models\Permission::query()->where('name', AdminPermission::BUILDINGS_MANAGE)->firstOrFail();

    expect($role->permissions()->where('permissions.id', $permission->id)->exists())->toBeTrue();
});
