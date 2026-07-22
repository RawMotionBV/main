<?php

use App\Models\ResearchCategory;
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

test('research page shows category blocks and starter miners', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    app(PlayerSetupService::class)->setup($user);

    $response = $this->actingAs($user)->get(route('research.index'));

    $response->assertOk()
        ->assertSee(__('Mining'))
        ->assertSee('Miner Iron')
        ->assertSee('Drill Gas')
        ->assertSee(__('Energy'))
        ->assertSee('Solar Panels');
});

test('advanced iridium research stays locked until base miner completes', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    app(PlayerSetupService::class)->setup($user);
    \App\Models\PlayerResource::query()->where('user_id', $user->id)->update(
        canonicalPlayerResources(['electricity' => 5000, 'iron' => 500, 'iridium' => 500])
    );

    $advanced = ResearchDefinition::query()->where('key', 'advanced_miner_iridium')->firstOrFail();
    $base = ResearchDefinition::query()->where('key', 'miner_iridium')->firstOrFail();

    $this->actingAs($user)->get(route('research.index'))
        ->assertSee('Advanced Miner Iridium')
        ->assertSee(__('Locked'));

    app(TimedQueueService::class)->enqueueResearch($user->fresh(), $base->id);
    $item = \App\Models\TimedQueueItem::query()->where('user_id', $user->id)->where('subject_key', (string) $base->id)->firstOrFail();
    $item->update(['completes_at' => now()->subSecond()]);
    app(TimedQueueService::class)->processAllDue();

    $this->actingAs($user->fresh())->get(route('research.index'))
        ->assertSee(__('Available'));
});

test('admin can create linked researches', function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create();
    $admin->roles()->attach(\App\Models\Role::query()->where('name', \App\Support\AdminRole::SUPER_ADMIN)->firstOrFail());

    $category = ResearchCategory::query()->where('key', 'mining')->firstOrFail();
    $parent = ResearchDefinition::query()->where('key', 'miner_iron')->firstOrFail();

    $this->actingAs($admin)->post(route('admin.research-definitions.store'), [
        'key' => 'test_tier2_iron',
        'title' => 'Tier 2 Iron',
        'description' => 'Test follow-up',
        'research_category_id' => $category->id,
        'build_seconds' => 90,
        'sort_order' => 99,
        'is_active' => 1,
        'prerequisite_research_ids' => [$parent->id],
        'cost_iron' => 10,
        'cost_electricity' => 20,
    ])->assertRedirect();

    $created = ResearchDefinition::query()->where('key', 'test_tier2_iron')->first();
    expect($created)->not->toBeNull()
        ->and($created->prerequisiteIds())->toBe([$parent->id]);
});

test('legacy research queue url redirects to research page', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    app(PlayerSetupService::class)->setup($user);

    $this->actingAs($user)->get('/queues/research')->assertRedirect(route('research.index'));
});
