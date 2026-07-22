<?php

use App\Enums\FleetStrikeStatus;
use App\Enums\GameRoundStatus;
use App\Enums\SectorDangerLevel;
use App\Enums\SectorResourceFocus;
use App\Enums\ShipStatus;
use App\Enums\BattleStatus;
use App\Models\Battle;
use App\Models\BattleLog;
use App\Enums\TimedQueueStatus;
use App\Models\FleetStrike;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\RoundPlanetAssignment;
use App\Models\Sector;
use App\Models\Ship;
use App\Models\PlayerMessage;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Combat\FleetStrikeSchedulingService;
use App\Services\Fleet\FleetManagementService;
use App\Services\Queues\TimedQueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    app(\App\Services\Balance\GameBalanceService::class)->ensureDefaults();
});

function fleetStrikeRound(): GameRound
{
    return GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Strike Season',
        'start_at' => now()->subDay(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => GameRoundStatus::Active->value,
        'is_active' => true,
    ]);
}

function fleetStrikeCommander(): User
{
    $user = User::factory()->create();
    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => $user->name,
        'faction_name' => 'Independent',
        'level' => 5,
        'experience' => 0,
        'current_day' => 1,
    ]);
    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(['electricity' => 5000, 'iron' => 5000]),
        ['user_id' => $user->id],
    ));

    return $user;
}

function fleetStrikeTestSetup(): array
{
    $round = fleetStrikeRound();
    $attacker = fleetStrikeCommander();
    $sector = Sector::query()->create([
        'name' => 'Strike Sector',
        'slug' => 'strike-sector-'.uniqid(),
        'description' => 'Test',
        'danger_level' => SectorDangerLevel::Low,
        'resource_focus' => SectorResourceFocus::Balanced,
        'min_commander_level' => 1,
        'is_starting_sector' => true,
        'is_active' => true,
    ]);
    $originPlanet = Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'Origin World',
        'slug' => 'origin-'.uniqid(),
        'max_players' => 20,
        'sort_order' => 0,
        'is_active' => true,
    ]);
    $assignment = RoundPlanetAssignment::query()->create([
        'user_id' => $attacker->id,
        'game_round_id' => $round->id,
        'planet_id' => $originPlanet->id,
    ]);

    $defender = fleetStrikeCommander();
    $targetPlanet = Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'Enemy Colony',
        'slug' => 'enemy-colony-'.uniqid(),
        'max_players' => 20,
        'sort_order' => 1,
        'is_active' => true,
    ]);
    RoundPlanetAssignment::query()->create([
        'user_id' => $defender->id,
        'game_round_id' => $round->id,
        'planet_id' => $targetPlanet->id,
    ]);

    foreach (\App\Services\PlayerSetupService::STARTER_SHIPS as $ship) {
        Ship::query()->create(array_merge($ship, [
            'user_id' => $attacker->id,
            'game_round_id' => $round->id,
            'planet_id' => $originPlanet->id,
        ]));
    }

    app(\App\Services\Fleet\FleetPageService::class)->present($attacker, $assignment);

    $fleetService = app(FleetManagementService::class);
    $fleet = $fleetService->createFleet($attacker, $originPlanet, 'Strike Wing');
    $class = Ship::query()->where('user_id', $attacker->id)->inHangar($originPlanet->id)->value('ship_class');
    $assigned = $fleetService->assignShipsToFleet($attacker, $fleet, $class, 1);

    return compact('round', 'attacker', 'defender', 'originPlanet', 'targetPlanet', 'fleet', 'assignment', 'assigned');
}

test('commander can preview and launch fleet strike', function () {
    extract(fleetStrikeTestSetup());

    $targetKey = $defender->id.':'.$targetPlanet->id;

    $this->actingAs($attacker)
        ->get(route('planets.attack', $originPlanet).'?fleet_id='.$fleet->id.'&target_key='.$targetKey)
        ->assertOk()
        ->assertSee('Strike summary')
        ->assertSee('Strike Wing');

    $this->actingAs($attacker)
        ->post(route('planets.attack.store', $originPlanet), [
            'fleet_id' => $fleet->id,
            'target_key' => $targetKey,
            'confirm_launch' => '1',
        ])
        ->assertRedirect(route('planets.attack', $originPlanet));

    $strike = FleetStrike::query()->where('fleet_id', $fleet->id)->first();
    expect($strike)->not->toBeNull()
        ->and($strike->status)->toBe(FleetStrikeStatus::InTransit)
        ->and(Ship::query()->where('fleet_id', $fleet->id)->where('status', ShipStatus::Deployed)->count())->toBe(1);

    expect(
        FleetStrike::query()
            ->where('fleet_id', $fleet->id)
            ->whereIn('status', FleetStrikeStatus::active())
            ->exists()
    )->toBeTrue();
});

test('strike transit completion opens pending battle', function () {
    extract(fleetStrikeTestSetup());

    $scheduler = app(FleetStrikeSchedulingService::class);
    $strike = $scheduler->confirmAndSchedule($attacker, $fleet, $defender, $targetPlanet, $round);

    TimedQueueItem::query()->where('id', $strike->timed_queue_item_id)->update([
        'completes_at' => now()->subMinute(),
    ]);

    app(TimedQueueService::class)->syncForUser($attacker->fresh());

    $strike->refresh();
    expect($strike->battle_id)->not->toBeNull()
        ->and($strike->combat_timed_queue_item_id)->not->toBeNull()
        ->and($strike->status)->toBe(FleetStrikeStatus::EngagementReady);

    $item = TimedQueueItem::query()->find($strike->timed_queue_item_id);
    expect($item->status)->toBe(TimedQueueStatus::Completed);
});

test('combat task auto-resolves battle and schedules return', function () {
    config(['galactic.war.battle.deterministic' => true]);
    config(['galactic.war.fleet_strike.engagement_seconds' => 0]);

    extract(fleetStrikeTestSetup());

    $defenderShip = Ship::query()->create([
        'user_id' => $defender->id,
        'game_round_id' => $round->id,
        'planet_id' => $targetPlanet->id,
        'name' => 'Defense Frigate',
        'ship_class' => 'Defense Frigate',
        'status' => ShipStatus::Idle,
        'health' => 100,
        'attack' => 40,
        'defense' => 40,
        'speed' => 10,
        'repair_cost_credits' => 10,
    ]);

    $scheduler = app(FleetStrikeSchedulingService::class);
    $strike = $scheduler->confirmAndSchedule($attacker, $fleet, $defender, $targetPlanet, $round);

    TimedQueueItem::query()->where('id', $strike->timed_queue_item_id)->update(['completes_at' => now()->subMinute()]);
    app(TimedQueueService::class)->syncForUser($attacker->fresh());

    $strike->refresh();
    TimedQueueItem::query()->where('id', $strike->combat_timed_queue_item_id)->update(['completes_at' => now()->subMinute()]);
    app(TimedQueueService::class)->syncForUser($attacker->fresh());

    $strike->refresh();
    $battle = Battle::query()->findOrFail($strike->battle_id);

    expect($battle->status)->toBe(BattleStatus::Resolved)
        ->and($strike->combat_resolved_at)->not->toBeNull()
        ->and($strike->combat_outcome)->not->toBeNull()
        ->and(BattleLog::query()->where('battle_id', $battle->id)->exists())->toBeTrue()
        ->and(in_array($strike->status, [FleetStrikeStatus::Returning, FleetStrikeStatus::Returned], true))->toBeTrue();

    expect(
        PlayerMessage::query()
            ->where('user_id', $attacker->id)
            ->where('category', 'battle_report')
            ->where('battle_id', $battle->id)
            ->exists()
    )->toBeTrue();
});

test('combat resolution is idempotent', function () {
    config(['galactic.war.fleet_strike.engagement_seconds' => 0]);
    extract(fleetStrikeTestSetup());

    $scheduler = app(FleetStrikeSchedulingService::class);
    $strike = $scheduler->confirmAndSchedule($attacker, $fleet, $defender, $targetPlanet, $round);

    TimedQueueItem::query()->where('id', $strike->timed_queue_item_id)->update(['completes_at' => now()->subMinute()]);
    app(TimedQueueService::class)->syncForUser($attacker->fresh());
    $strike->refresh();

    TimedQueueItem::query()->where('id', $strike->combat_timed_queue_item_id)->update(['completes_at' => now()->subMinute()]);
    app(TimedQueueService::class)->syncForUser($attacker->fresh());

    $logs = BattleLog::query()->where('battle_id', $strike->battle_id)->count();

    app(\App\Services\Combat\FleetStrikeCombatResolutionService::class)->resolveByStrikeId($strike->id);

    expect(BattleLog::query()->where('battle_id', $strike->battle_id)->count())->toBe($logs);
});

test('second strike on same fleet is blocked', function () {
    extract(fleetStrikeTestSetup());

    $scheduler = app(FleetStrikeSchedulingService::class);
    $scheduler->confirmAndSchedule($attacker, $fleet, $defender, $targetPlanet, $round);

    expect(fn () => $scheduler->confirmAndSchedule($attacker, $fleet->fresh(), $defender, $targetPlanet, $round))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});
