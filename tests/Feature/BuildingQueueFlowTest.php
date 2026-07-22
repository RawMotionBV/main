<?php

use App\Enums\TimedQueueStatus;
use App\Services\Buildings\PlanetBuildingQueueService;
use App\Services\Buildings\PlanetBuildingSlotService;
use App\Services\Queues\TimedQueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    app(\App\Services\Balance\GameBalanceService::class)->ensureDefaults();
});

test('building page shows construction queue panel with active project', function () {
    $user = buildingTestCommander();
    ['planet' => $planet, 'assignment' => $assignment] = buildingTestPlanetWithAssignment($user);
    $definition = buildingTestDefinition('queue_panel_test');

    $slotService = app(PlanetBuildingSlotService::class);
    $slots = $slotService->ensureSlots($assignment);
    $emptySlot = collect($slots)->first(fn ($s) => $s->state->value === 'empty');

    app(PlanetBuildingQueueService::class)->enqueueConstruct($user, $assignment, $emptySlot, $definition);

    $this->actingAs($user)
        ->get(route('planets.buildings', $planet))
        ->assertOk()
        ->assertSee(__('Active construction'))
        ->assertSee('Solar Plant');
});

test('second construct queues behind active build on same planet', function () {
    $user = buildingTestCommander();
    ['assignment' => $assignment] = buildingTestPlanetWithAssignment($user);
    $defA = buildingTestDefinition('queue_a_'.uniqid());
    $defB = buildingTestDefinition('queue_b_'.uniqid());
    $defB->update(['name' => 'Ore Refinery']);

    $slotService = app(PlanetBuildingSlotService::class);
    $slots = $slotService->ensureSlots($assignment);
    $empty = collect($slots)->filter(fn ($s) => $s->state->value === 'empty')->values();

    $queue = app(PlanetBuildingQueueService::class);
    $first = $queue->enqueueConstruct($user, $assignment, $empty[0], $defA);
    expect($first->status)->toBe(TimedQueueStatus::Active);

    $second = $queue->enqueueConstruct($user->fresh(), $assignment, $empty[1], $defB);
    expect($second->status)->toBe(TimedQueueStatus::Queued);

    $first->update(['completes_at' => now()->subSecond()]);
    app(TimedQueueService::class)->processAllDue();

    expect($second->fresh()->status)->toBe(TimedQueueStatus::Active);
});
