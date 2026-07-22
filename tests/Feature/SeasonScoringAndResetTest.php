<?php

use App\Enums\SeasonEntityType;
use App\Models\GameRound;
use App\Models\PlayerResearch;
use App\Models\PlayerRoundScoreEvent;
use App\Models\PlayerSeasonUnlock;
use App\Models\SeasonEntityPointValue;
use App\Models\SeasonUnlockNode;
use App\Models\SeasonUnlockTree;
use App\Models\Ship;
use App\Models\ShipDefinition;
use App\Models\User;
use App\Services\GameRounds\SeasonalPlayerResetService;
use App\Services\Season\SeasonUnlockService;
use App\Services\War\PlayerRoundScoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seasonTestRound(): GameRound
{
    return GameRound::query()->create([
        'sequence' => 900,
        'name' => 'Test Season',
        'start_at' => now()->subDay(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);
}

test('season entity points drive base score without level', function () {
    $user = User::factory()->create();
    $round = seasonTestRound();

    $def = ShipDefinition::query()->first();
    if ($def === null) {
        $this->markTestSkipped('No ship definitions seeded.');
    }

    SeasonEntityPointValue::query()->create([
        'entity_type' => SeasonEntityType::ShipDefinition,
        'entity_id' => $def->id,
        'points' => 42,
        'is_active' => true,
        'label' => 'Test hull',
    ]);

    app(\App\Services\Season\SeasonEntityPointService::class)->forgetCache();

    Ship::query()->create([
        'user_id' => $user->id,
        'name' => 'Test',
        'ship_class' => $def->ship_class,
        'status' => \App\Enums\ShipStatus::Idle,
        'health' => 100,
        'attack' => 1,
        'defense' => 1,
        'speed' => 1,
        'repair_cost_credits' => 1,
    ]);

    $scoreService = app(PlayerRoundScoreService::class);
    $row = $scoreService->ensureScore($user, $round);

    expect($row->points)->toBeGreaterThanOrEqual(42);
});

test('ship destruction applies negative seasonal score event', function () {
    $user = User::factory()->create();
    $round = seasonTestRound();

    SeasonEntityPointValue::query()->create([
        'entity_type' => SeasonEntityType::ShipInstance,
        'entity_key' => 'Scout Corvette',
        'points' => 30,
        'is_active' => true,
    ]);
    app(\App\Services\Season\SeasonEntityPointService::class)->forgetCache();

    $ship = Ship::query()->create([
        'user_id' => $user->id,
        'name' => 'Loss',
        'ship_class' => 'Scout Corvette',
        'status' => \App\Enums\ShipStatus::Idle,
        'health' => 10,
        'attack' => 1,
        'defense' => 1,
        'speed' => 1,
        'repair_cost_credits' => 1,
    ]);

    $scoreService = app(PlayerRoundScoreService::class);
    $scoreService->ensureScore($user, $round);
    $before = $scoreService->ensureScore($user, $round)->points;

    app(\App\Services\Season\SeasonalAssetScoreService::class)->applyShipDestroyed($user, $round, $ship, 'test');

    $after = $scoreService->ensureScore($user, $round)->fresh()->points;
    expect($after)->toBe($before - 30);

    expect(PlayerRoundScoreEvent::query()->where('reason', 'ship_destroyed')->exists())->toBeTrue();
});

test('seasonal reset clears research and unlock progress', function () {
    $user = User::factory()->create();
    $round = seasonTestRound();

    PlayerResearch::query()->create([
        'user_id' => $user->id,
        'research_key' => 'ground_rockets',
        'level' => 3,
    ]);

    $tree = SeasonUnlockTree::query()->create([
        'slug' => 'test-tree',
        'name' => 'Test',
        'category' => 'general',
    ]);
    $node = SeasonUnlockNode::query()->create([
        'season_unlock_tree_id' => $tree->id,
        'slug' => 'node-a',
        'name' => 'A',
    ]);
    PlayerSeasonUnlock::query()->create([
        'user_id' => $user->id,
        'game_round_id' => $round->id,
        'season_unlock_node_id' => $node->id,
        'unlocked_at' => now(),
    ]);

    app(SeasonalPlayerResetService::class)->resetAllPlayers($round);

    expect(PlayerResearch::query()->count())->toBe(0);
    expect(PlayerSeasonUnlock::query()->count())->toBe(0);
});

test('unlock gate blocks shipyard when node linked', function () {
    $user = User::factory()->create();
    $round = seasonTestRound();
    $def = ShipDefinition::query()->first();
    if ($def === null) {
        $this->markTestSkipped('No ship definitions.');
    }

    $tree = SeasonUnlockTree::query()->create(['slug' => 'ships-test', 'name' => 'Ships', 'category' => 'ships']);
    SeasonUnlockNode::query()->create([
        'season_unlock_tree_id' => $tree->id,
        'slug' => 'gate-'.$def->id,
        'name' => 'Gate',
        'linked_entity_type' => SeasonEntityType::ShipDefinition,
        'linked_entity_id' => $def->id,
    ]);

    $service = app(SeasonUnlockService::class);
    expect($service->canUseEntity($user, $round, SeasonEntityType::ShipDefinition, $def->id))->toBeFalse();
});
