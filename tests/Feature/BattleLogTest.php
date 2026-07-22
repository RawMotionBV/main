<?php

use App\Enums\GameRoundStatus;
use App\Enums\ShipStatus;
use App\Models\BattleLog;
use App\Models\GameRound;
use App\Models\PlayerMessage;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\Ship;
use App\Models\User;
use App\Services\War\BattleService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['galactic.war.battle.deterministic' => true]);
});

function battleLogActiveRound(): GameRound
{
    return GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Test Round',
        'start_at' => now()->subDay(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => GameRoundStatus::Active->value,
        'is_active' => true,
    ]);
}

function battleLogFleetUser(): User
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
    PlayerResource::query()->create([
        'user_id' => $user->id,
        'credits' => 200,
        'iron' => 0,
        'crystal' => 0,
        'gas' => 0,
    ]);
    Ship::query()->create([
        'user_id' => $user->id,
        'name' => 'Frigate',
        'ship_class' => 'frigate',
        'status' => ShipStatus::Idle,
        'health' => 100,
        'attack' => 40,
        'defense' => 30,
        'speed' => 10,
        'repair_cost_credits' => 10,
    ]);

    return $user;
}

test('battle resolution creates structured battle log', function () {
    $round = battleLogActiveRound();
    $attacker = battleLogFleetUser();
    $defender = battleLogFleetUser();

    $battle = app(BattleService::class)->createAttack($attacker, $defender, $round);
    app(BattleService::class)->launch($battle, $attacker);

    $log = BattleLog::query()->where('battle_id', $battle->id)->first();

    expect($log)->not->toBeNull()
        ->and($log->participants)->toHaveCount(2)
        ->and($log->events)->toHaveCount(4)
        ->and($log->factors->pluck('factor_key')->all())->toContain('ships_total', 'attack_power_total', 'defense_power_total');

    expect(PlayerMessage::query()->where('category', 'battle_report')->whereNotNull('battle_log_id')->count())->toBe(2);
});

test('battle participant can view battle report', function () {
    $round = battleLogActiveRound();
    $attacker = battleLogFleetUser();
    $defender = battleLogFleetUser();

    $battle = app(BattleService::class)->createAttack($attacker, $defender, $round);
    app(BattleService::class)->launch($battle, $attacker);

    $this->actingAs($attacker)
        ->get(route('battles.show', $battle))
        ->assertOk()
        ->assertSee('Battle report');

    $this->actingAs($defender)
        ->get(route('battles.index'))
        ->assertOk()
        ->assertSee('Battle #'.$battle->id);
});

test('non participant receives forbidden when viewing battle report', function () {
    $round = battleLogActiveRound();
    $attacker = battleLogFleetUser();
    $defender = battleLogFleetUser();
    $stranger = battleLogFleetUser();

    $battle = app(BattleService::class)->createAttack($attacker, $defender, $round);
    app(BattleService::class)->launch($battle, $attacker);

    $this->actingAs($stranger)
        ->get(route('battles.show', $battle))
        ->assertForbidden();
});
