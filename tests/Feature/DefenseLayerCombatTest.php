<?php

use App\Models\BuildingDefinition;
use App\Models\PlanetBuilding;
use App\Models\RoundPlanetAssignment;
use App\Services\Balance\GameBalanceService;
use App\Services\Buildings\PlanetBuildingSlotService;
use App\Services\Combat\FleetStrikeSchedulingService;
use App\Services\Defense\PlanetDefenseLayerSyncService;
use App\Services\Queues\TimedQueueService;
use Database\Seeders\DefenseBuildingDefinitionsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    app(GameBalanceService::class)->ensureDefaults();
    $this->seed(DefenseBuildingDefinitionsSeeder::class);
});

test('defense building sync creates planet defense layer', function () {
    ['assignment' => $assignment, 'planet' => $planet] = defenseResearchPlanetSetup();

    $definition = BuildingDefinition::query()->where('key', 'planetary_shield')->firstOrFail();
    app(PlanetBuildingSlotService::class)->ensureSlots($assignment);

    PlanetBuilding::query()->create([
        'round_planet_assignment_id' => $assignment->id,
        'planet_id' => $planet->id,
        'planet_building_slot_id' => $assignment->buildingSlots()->firstOrFail()->id,
        'building_definition_id' => $definition->id,
        'level' => 2,
        'built_at' => now(),
    ]);

    $layers = app(PlanetDefenseLayerSyncService::class)->syncForAssignment($assignment);

    expect($layers)->toHaveCount(1)
        ->and($layers->first()->layer_key)->toBe('planetary_shield')
        ->and($layers->first()->current_hp)->toBe(900);
});

test('fleet strike resolution records defense layer combat context', function () {
    app(GameBalanceService::class)->set('war.battle.deterministic', ['v' => true]);
    app(GameBalanceService::class)->set('war.fleet_strike.engagement_seconds', ['v' => 0]);

    extract(fleetStrikeTestSetup());

    $defenderAssignment = RoundPlanetAssignment::query()
        ->where('user_id', $defender->id)
        ->where('planet_id', $targetPlanet->id)
        ->firstOrFail();

    app(PlanetBuildingSlotService::class)->ensureSlots($defenderAssignment);

    PlanetBuilding::query()->create([
        'round_planet_assignment_id' => $defenderAssignment->id,
        'planet_id' => $targetPlanet->id,
        'planet_building_slot_id' => $defenderAssignment->buildingSlots()->firstOrFail()->id,
        'building_definition_id' => BuildingDefinition::query()->where('key', 'orbital_fortress')->value('id'),
        'level' => 2,
        'built_at' => now(),
    ]);

    app(PlanetDefenseLayerSyncService::class)->syncForAssignment($defenderAssignment);

    $strike = app(FleetStrikeSchedulingService::class)->confirmAndSchedule($attacker, $fleet, $defender, $targetPlanet, $round);

    \App\Models\TimedQueueItem::query()->where('id', $strike->timed_queue_item_id)->update(['completes_at' => now()->subMinute()]);
    app(TimedQueueService::class)->syncForUser($attacker->fresh());
    $strike->refresh();

    \App\Models\TimedQueueItem::query()->where('id', $strike->combat_timed_queue_item_id)->update(['completes_at' => now()->subMinute()]);
    app(TimedQueueService::class)->syncForUser($attacker->fresh());

    $strike->refresh();

    expect($strike->result_payload['defense_layers']['power_bonus'] ?? 0)->toBe(65)
        ->and($strike->result_payload['defense_layers']['structures_engaged'] ?? 0)->toBe(1)
        ->and($strike->battle_id)->not->toBeNull();

    $log = \App\Models\BattleLog::query()->where('battle_id', $strike->battle_id)->firstOrFail();
    expect($log->factors->firstWhere('factor_key', 'planetary_defense'))->not->toBeNull()
        ->and($log->events->contains(fn ($e) => $e->event_type === \App\Enums\BattleLogEventType::DefenseLayersApplied))->toBeTrue();
});

test('shields absorb planet strike damage and persist layer hp', function () {
    app(GameBalanceService::class)->set('war.battle.deterministic', ['v' => true]);
    app(GameBalanceService::class)->set('war.fleet_strike.engagement_seconds', ['v' => 0]);
    app(GameBalanceService::class)->set('war.fleet_strike.planet_damage_on_win', ['v' => 20]);

    extract(fleetStrikeTestSetup());

    $defenderAssignment = RoundPlanetAssignment::query()
        ->where('user_id', $defender->id)
        ->where('planet_id', $targetPlanet->id)
        ->firstOrFail();

    app(PlanetBuildingSlotService::class)->ensureSlots($defenderAssignment);

    PlanetBuilding::query()->create([
        'round_planet_assignment_id' => $defenderAssignment->id,
        'planet_id' => $targetPlanet->id,
        'planet_building_slot_id' => $defenderAssignment->buildingSlots()->firstOrFail()->id,
        'building_definition_id' => BuildingDefinition::query()->where('key', 'planetary_shield')->value('id'),
        'level' => 2,
        'built_at' => now(),
    ]);

    PlanetBuilding::query()->create([
        'round_planet_assignment_id' => $defenderAssignment->id,
        'planet_id' => $targetPlanet->id,
        'planet_building_slot_id' => $defenderAssignment->buildingSlots()->skip(1)->firstOrFail()->id,
        'building_definition_id' => BuildingDefinition::query()->where('key', 'laser_turret')->value('id'),
        'level' => 2,
        'built_at' => now(),
    ]);

    app(PlanetDefenseLayerSyncService::class)->syncForAssignment($defenderAssignment);
    $layerBefore = \App\Models\PlanetDefenseLayer::query()->where('layer_key', 'planetary_shield')->firstOrFail();
    $hpBefore = $layerBefore->current_hp;

    $strike = app(FleetStrikeSchedulingService::class)->confirmAndSchedule($attacker, $fleet, $defender, $targetPlanet, $round);
    \App\Models\TimedQueueItem::query()->where('id', $strike->timed_queue_item_id)->update(['completes_at' => now()->subMinute()]);
    app(TimedQueueService::class)->syncForUser($attacker->fresh());
    $strike->refresh();
    \App\Models\TimedQueueItem::query()->where('id', $strike->combat_timed_queue_item_id)->update(['completes_at' => now()->subMinute()]);
    app(TimedQueueService::class)->syncForUser($attacker->fresh());
    $strike->refresh();

    $mitigation = $strike->result_payload['defense_layers']['mitigation'] ?? [];
    expect((int) ($mitigation['shield_absorbed'] ?? 0))->toBeGreaterThan(0)
        ->and($strike->result_payload['defense_layers']['laser_defense_power'] ?? 0)->toBeGreaterThan(0);

    $layerAfter = $layerBefore->fresh();
    expect($layerAfter->current_hp)->toBeLessThan($hpBefore);

    app(\App\Services\Combat\FleetStrikeCombatResolutionService::class)->resolveByStrikeId($strike->id);
    expect($layerAfter->fresh()->current_hp)->toBe($layerAfter->current_hp);
});
