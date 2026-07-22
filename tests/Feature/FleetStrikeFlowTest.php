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
    $balance = app(\App\Services\Balance\GameBalanceService::class);
    $balance->set('war.battle.deterministic', ['v' => true]);
    $balance->set('war.fleet_strike.engagement_seconds', ['v' => 0]);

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

    expect($strike->result_payload['balance_settings'] ?? null)->toBeArray()
        ->and($strike->result_payload['balance_settings']['war.fleet_strike.victory_ratio'] ?? null)->not->toBeNull();
});

test('combat resolution is idempotent', function () {
    app(\App\Services\Balance\GameBalanceService::class)->set('war.fleet_strike.engagement_seconds', ['v' => 0]);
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
