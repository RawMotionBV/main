<?php

use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\PlayerResource;
use App\Models\ResearchDefinition;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\PlayerSetupService;
use App\Services\Queues\TimedQueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\ResearchTreeSeeder::class);
    $this->seed(\Database\Seeders\TimedQueueDefinitionSeeder::class);
});

function timedQueueUser(): User
{
    $user = User::factory()->create();
    app(PlayerSetupService::class)->setup($user);
    PlayerResource::query()->where('user_id', $user->id)->update(
        canonicalPlayerResources([
            'electricity' => 5000,
            'iron' => 500,
            'iridium' => 500,
            'gas' => 500,
        ])
    );

    return $user->fresh();
}

test('enqueue deducts resources and stores cost snapshot', function () {
    $user = timedQueueUser();
    $research = ResearchDefinition::query()->where('key', 'basic_scanning')->firstOrFail();
    $beforeIron = $user->playerResource->iron;

    $service = app(TimedQueueService::class);
    $item = $service->enqueueResearch($user, $research->id);

    expect($item->status)->toBe(TimedQueueStatus::Active)
        ->and($item->cost_snapshot)->toBe(\App\Support\ResourceMap::normalizeAmounts(['iron' => 40, 'iridium' => 20]))
        ->and($user->fresh()->playerResource->iron)->toBe($beforeIron - 40);
});

test('completing research advances queued item and applies snapshot isolation', function () {
    $user = timedQueueUser();
    $basic = ResearchDefinition::query()->where('key', 'basic_scanning')->firstOrFail();
    $advanced = ResearchDefinition::query()->where('key', 'advanced_hull')->firstOrFail();

    $followUp = ResearchDefinition::query()->create([
        'key' => 'test_followup',
        'title' => 'Follow-up',
        'cost_json' => ['iron' => 1],
        'build_seconds' => 15,
        'prerequisite_research_ids' => [],
        'is_active' => true,
    ]);

    $service = app(TimedQueueService::class);
    $first = $service->enqueueResearch($user, $basic->id);

    $first->update(['completes_at' => now()->subSecond()]);
    $service->processAllDue();

    $second = $service->enqueueResearch($user, $advanced->id);
    $third = $service->enqueueResearch($user, $followUp->id);

    expect($third->status)->toBe(TimedQueueStatus::Queued);

    $second->update(['completes_at' => now()->subSecond()]);
    $service->processAllDue();

    $second->refresh();
    $third->refresh();

    expect($second->status)->toBe(TimedQueueStatus::Completed)
        ->and($third->status)->toBe(TimedQueueStatus::Active)
        ->and($third->completes_at)->not->toBeNull();

    $followUp->update(['build_seconds' => 9999]);
    $third->update(['completes_at' => now()->subSecond()]);
    $service->processAllDue();
    $third->refresh();

    expect($third->status)->toBe(TimedQueueStatus::Completed)
        ->and($third->duration_seconds)->toBe(15);
});

test('shipyard enqueue uses quantity for duration snapshot', function () {
    $user = timedQueueUser();
    $service = app(TimedQueueService::class);

    $basic = ResearchDefinition::query()->where('key', 'basic_scanning')->firstOrFail();
    $advanced = ResearchDefinition::query()->where('key', 'advanced_hull')->firstOrFail();
    TimedQueueItem::query()->create([
        'user_id' => $user->id,
        'queue_type' => TimedQueueType::Research,
        'subject_key' => (string) $basic->id,
        'status' => TimedQueueStatus::Completed,
        'position' => 0,
        'duration_seconds' => 30,
        'completed_at' => now(),
        'cost_snapshot' => [],
    ]);
    TimedQueueItem::query()->create([
        'user_id' => $user->id,
        'queue_type' => TimedQueueType::Research,
        'subject_key' => (string) $advanced->id,
        'status' => TimedQueueStatus::Completed,
        'position' => 0,
        'duration_seconds' => 60,
        'completed_at' => now(),
        'cost_snapshot' => [],
    ]);

    $shipDef = \App\Models\ShipDefinition::query()->where('key', 'scout_corvette_mk2')->firstOrFail();
    $item = $service->enqueueShipyard($user, $shipDef->id, 3);

    expect($item->quantity)->toBe(3)
        ->and($item->duration_seconds)->toBe($shipDef->build_seconds * 3);
});

test('process due command completes overdue active items', function () {
    $user = timedQueueUser();
    $research = ResearchDefinition::query()->where('key', 'basic_scanning')->firstOrFail();
    $item = app(TimedQueueService::class)->enqueueResearch($user, $research->id);
    $item->update(['completes_at' => now()->subMinute()]);

    Artisan::call('timed-queue:process-due');

    expect($item->fresh()->status)->toBe(TimedQueueStatus::Completed);
});
