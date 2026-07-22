<?php

use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\ResearchDefinition;
use App\Models\Ship;
use App\Models\ShipDefinition;
use App\Models\TimedQueueItem;
use App\Services\Shipyard\PlanetShipyardQueueService;
use App\Services\Queues\TimedQueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    app(\App\Services\Balance\GameBalanceService::class)->ensureDefaults();
    $this->seed(\Database\Seeders\ResearchTreeSeeder::class);
    $this->seed(\Database\Seeders\TimedQueueDefinitionSeeder::class);
});

test('shipyard page shows production queue and hull blueprints', function () {
    require_once __DIR__.'/PlanetBuildingTest.php';

    $user = buildingTestCommander();
    ['planet' => $planet, 'assignment' => $assignment] = buildingTestPlanetWithAssignment($user);
    completeShipPrerequisites($user);

    $shipDef = ShipDefinition::query()->where('key', 'scout_corvette_mk2')->firstOrFail();

    app(PlanetShipyardQueueService::class)->enqueueProduction($user, $assignment, $shipDef, 2);

    $this->actingAs($user)
        ->get(route('planets.shipyard', $planet))
        ->assertOk()
        ->assertSee(__('Fleet production'))
        ->assertSee(__('Active production'))
        ->assertSee($shipDef->name);
});

test('second ship order queues behind active production on same planet', function () {
    require_once __DIR__.'/PlanetBuildingTest.php';

    $user = buildingTestCommander();
    ['assignment' => $assignment] = buildingTestPlanetWithAssignment($user);
    completeShipPrerequisites($user);

    $shipDef = ShipDefinition::query()->where('key', 'scout_corvette_mk2')->firstOrFail();
    $queue = app(PlanetShipyardQueueService::class);

    $first = $queue->enqueueProduction($user, $assignment, $shipDef, 1);
    expect($first->status)->toBe(TimedQueueStatus::Active);

    $second = $queue->enqueueProduction($user->fresh(), $assignment, $shipDef, 3);
    expect($second->status)->toBe(TimedQueueStatus::Queued);

    $beforeCount = Ship::query()->where('user_id', $user->id)->count();
    $first->update(['completes_at' => now()->subSecond()]);
    app(TimedQueueService::class)->processAllDue();

    expect($second->fresh()->status)->toBe(TimedQueueStatus::Active)
        ->and(Ship::query()->where('user_id', $user->id)->count())->toBe($beforeCount + 1);
});

function completeShipPrerequisites(\App\Models\User $user): void
{
    $advanced = ResearchDefinition::query()->where('key', 'advanced_hull')->first();
    if ($advanced === null) {
        return;
    }

    $roundId = \App\Models\GameRound::active()?->id;

    TimedQueueItem::query()->updateOrCreate(
        [
            'user_id' => $user->id,
            'queue_type' => TimedQueueType::Research,
            'subject_key' => (string) $advanced->id,
            'game_round_id' => $roundId,
        ],
        [
            'status' => TimedQueueStatus::Completed,
            'position' => 0,
            'duration_seconds' => 1,
            'completed_at' => now(),
            'cost_snapshot' => [],
        ]
    );
}
