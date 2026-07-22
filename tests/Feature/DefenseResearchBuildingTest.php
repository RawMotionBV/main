<?php

use App\Enums\SectorDangerLevel;
use App\Enums\SectorResourceFocus;
use App\Models\BuildingDefinition;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\PlanetBuilding;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\RoundPlanetAssignment;
use App\Models\Sector;
use App\Models\User;
use App\Services\Buildings\PlanetBuildingSlotService;
use App\Services\Defense\PlanetDefenseLayerSyncService;
use App\Services\PlayerSetupService;
use App\Services\Queues\TimedQueueService;
use Database\Seeders\DefenseBuildingDefinitionsSeeder;
use Database\Seeders\DefenseResearchTreeSeeder;
use Database\Seeders\ResearchTreeSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(ResearchTreeSeeder::class);
    $this->seed(DefenseResearchTreeSeeder::class);
    $this->seed(DefenseBuildingDefinitionsSeeder::class);
});

test('research page shows defense category and unlock building hints', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    app(PlayerSetupService::class)->setup($user);

    $this->actingAs($user)->get(route('research.index'))
        ->assertOk()
        ->assertSee(__('Defense'))
        ->assertSee(__('Basic planetary shields'))
        ->assertSee(__('Unlocks buildings'))
        ->assertSee('Planetary shield grid')
        ->assertSee(__('Shield technology'))
        ->assertSee(__('Laser defense systems'))
        ->assertSee(__('Tier I — Basic'))
        ->assertSee(__('Capital shield lattice'));
});

test('orbital fortification research requires elite shield and laser tiers', function () {
    $fort = \App\Models\ResearchDefinition::query()->where('key', 'defense_fortification')->firstOrFail();
    $prereqKeys = $fort->prerequisites()->pluck('key')->sort()->values()->all();

    expect($prereqKeys)->toEqualCanonicalizing(['defense_lasers_elite', 'defense_shields_elite']);
});

test('defense tech tree is driven from config node count', function () {
    $configNodes = config('defense_research_tree.nodes', []);
    $dbCount = \App\Models\ResearchDefinition::query()
        ->whereIn('key', collect($configNodes)->pluck('key')->filter()->all())
        ->count();

    expect($dbCount)->toBe(count($configNodes));
});

test('defense buildings stay locked until required research completes', function () {
    ['user' => $user, 'planet' => $planet, 'assignment' => $assignment] = defenseResearchPlanetSetup();

    $shield = BuildingDefinition::query()->where('key', 'planetary_shield')->firstOrFail();
    $slot = $assignment->buildingSlots()->firstOrFail();

    $this->actingAs($user)->post(route('planets.buildings.construct', $planet->id), [
        'slot_id' => $slot->id,
        'building_definition_id' => $shield->id,
    ])->assertSessionHasErrors('research');

    $research = \App\Models\ResearchDefinition::query()->where('key', 'defense_shields_basic')->firstOrFail();
    app(TimedQueueService::class)->enqueueResearch($user, $research->id);
    $item = \App\Models\TimedQueueItem::query()->where('user_id', $user->id)->where('subject_key', (string) $research->id)->firstOrFail();
    $item->update(['completes_at' => now()->subSecond()]);
    app(TimedQueueService::class)->processAllDue();

    $this->actingAs($user->fresh())->post(route('planets.buildings.construct', $planet->id), [
        'slot_id' => $slot->id,
        'building_definition_id' => $shield->id,
    ])->assertRedirect();
});

test('buildings page shows locked defense structure hint', function () {
    ['user' => $user, 'planet' => $planet] = defenseResearchPlanetSetup();

    $this->actingAs($user)->get(route('planets.buildings', $planet->id))
        ->assertOk()
        ->assertSee('Planetary shield grid')
        ->assertSee(__('Requires research'));
});

test('completing shield research unlocks defense layer after construction', function () {
    ['user' => $user, 'assignment' => $assignment, 'planet' => $planet] = defenseResearchPlanetSetup();

    $research = \App\Models\ResearchDefinition::query()->where('key', 'defense_shields_basic')->firstOrFail();
    app(TimedQueueService::class)->enqueueResearch($user, $research->id);
    $item = \App\Models\TimedQueueItem::query()->where('user_id', $user->id)->where('subject_key', (string) $research->id)->firstOrFail();
    $item->update(['completes_at' => now()->subSecond()]);
    app(TimedQueueService::class)->processAllDue();

    $definition = BuildingDefinition::query()->where('key', 'planetary_shield')->firstOrFail();
    $slot = $assignment->buildingSlots()->where('state', 'empty')->firstOrFail();

    app(\App\Services\Buildings\PlanetBuildingQueueService::class)->enqueueConstruct(
        $user->fresh(),
        $assignment,
        $slot,
        $definition,
    );

    PlanetBuilding::query()->create([
        'round_planet_assignment_id' => $assignment->id,
        'planet_id' => $planet->id,
        'planet_building_slot_id' => $slot->id,
        'building_definition_id' => $definition->id,
        'level' => 2,
        'built_at' => now(),
    ]);

    $layers = app(PlanetDefenseLayerSyncService::class)->syncForAssignment($assignment->fresh());

    expect($layers)->toHaveCount(1)
        ->and($layers->first()->layer_key)->toBe('planetary_shield');
});
