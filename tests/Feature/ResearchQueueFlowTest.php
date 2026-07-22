<?php

use App\Enums\TimedQueueStatus;
use App\Models\ResearchDefinition;
use App\Models\User;
use App\Services\PlayerSetupService;
use App\Services\Queues\TimedQueueService;
use Database\Seeders\ResearchTreeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(ResearchTreeSeeder::class);
});

test('player can queue second research while first is active', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    app(PlayerSetupService::class)->setup($user);
    \App\Models\PlayerResource::query()->where('user_id', $user->id)->update(
        canonicalPlayerResources(['electricity' => 5000, 'iron' => 500, 'iridium' => 500, 'uranium' => 500, 'sulfur' => 500, 'gas' => 500])
    );

    $iron = ResearchDefinition::query()->where('key', 'miner_iron')->firstOrFail();
    $iridium = ResearchDefinition::query()->where('key', 'miner_iridium')->firstOrFail();

    $service = app(TimedQueueService::class);
    $first = $service->enqueueResearch($user, $iron->id);
    expect($first->status)->toBe(TimedQueueStatus::Active);

    $second = $service->enqueueResearch($user->fresh(), $iridium->id);
    expect($second->status)->toBe(TimedQueueStatus::Queued);

    $this->actingAs($user->fresh())
        ->get(route('research.index'))
        ->assertOk()
        ->assertSee(__('Active project'))
        ->assertSee(__('Upcoming queue'))
        ->assertSee('Miner Iridium');
});

test('completing active research auto-starts next queued item', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    app(PlayerSetupService::class)->setup($user);
    \App\Models\PlayerResource::query()->where('user_id', $user->id)->update(
        canonicalPlayerResources(['electricity' => 5000, 'iron' => 500, 'iridium' => 500])
    );

    $iron = ResearchDefinition::query()->where('key', 'miner_iron')->firstOrFail();
    $iridium = ResearchDefinition::query()->where('key', 'miner_iridium')->firstOrFail();

    $service = app(TimedQueueService::class);
    $service->enqueueResearch($user, $iron->id);
    $service->enqueueResearch($user->fresh(), $iridium->id);

    $active = \App\Models\TimedQueueItem::query()->where('user_id', $user->id)->where('status', TimedQueueStatus::Active)->firstOrFail();
    $active->update(['completes_at' => now()->subSecond()]);
    $service->processAllDue();

    expect(
        \App\Models\TimedQueueItem::query()
            ->where('user_id', $user->id)
            ->where('subject_key', (string) $iridium->id)
            ->where('status', TimedQueueStatus::Active)
            ->exists()
    )->toBeTrue();
});
