<?php

use App\Models\BuildingDefinition;
use App\Services\Defense\DefenseBuildingCatalog;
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

test('defense building dataset defines shield and laser tiers', function () {
    $catalog = app(DefenseBuildingCatalog::class);
    $keys = array_keys($catalog->allByKey());

    expect($keys)->toEqualCanonicalizing([
        'planetary_shield',
        'shield_generator',
        'capital_shield_array',
        'laser_turret',
        'advanced_laser_battery',
        'siege_laser_platform',
        'orbital_fortress',
    ]);

    expect($catalog->get('planetary_shield')['tier'] ?? null)->toBe('basic')
        ->and($catalog->get('capital_shield_array')['tier'] ?? null)->toBe('elite')
        ->and($catalog->get('laser_turret')['type'] ?? null)->toBe('laser');
});

test('catalog combat stats scale with building level', function () {
    $catalog = app(DefenseBuildingCatalog::class);

    $level1 = $catalog->combatStatsAtLevel('laser_turret', 1);
    $level3 = $catalog->combatStatsAtLevel('laser_turret', 3);

    expect($level3['max_hp'])->toBeGreaterThan($level1['max_hp'])
        ->and($level3['defense_power'])->toBeGreaterThan($level1['defense_power'])
        ->and($level1['shield_absorb_percent'])->toBe(0.0);

    $shield = $catalog->combatStatsAtLevel('planetary_shield', 2);
    expect($shield['shield_absorb_percent'])->toBeGreaterThan(0)
        ->and($shield['max_hp'])->toBe(900);
});

test('synced building definitions match dataset research mappings', function () {
    $catalog = app(DefenseBuildingCatalog::class);
    $definition = BuildingDefinition::query()->where('key', 'planetary_shield')->firstOrFail();

    expect($catalog->requiredResearchKeys('planetary_shield', 1))->toBe(['defense_shields_basic'])
        ->and($catalog->requiredResearchKeys('planetary_shield', 4))->toContain('defense_shields_elite')
        ->and($definition->prerequisites['research'] ?? [])->toBe(['defense_shields_basic']);
});

test('defense layer catalog reads combat values from dataset', function () {
    ['assignment' => $assignment, 'planet' => $planet] = defenseResearchPlanetSetup();

    $definition = BuildingDefinition::query()->where('key', 'siege_laser_platform')->firstOrFail();
    $building = \App\Models\PlanetBuilding::query()->create([
        'round_planet_assignment_id' => $assignment->id,
        'planet_id' => $planet->id,
        'planet_building_slot_id' => $assignment->buildingSlots()->firstOrFail()->id,
        'building_definition_id' => $definition->id,
        'level' => 2,
        'built_at' => now(),
    ]);

    $stats = app(\App\Services\Defense\DefenseLayerCatalog::class)->statsForBuilding($building);

    expect($stats['defense_power'])->toBe(120)
        ->and($stats['max_hp'])->toBe(960);
});
