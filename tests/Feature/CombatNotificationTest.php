<?php

use App\Enums\CombatAlertType;
use App\Enums\GameRoundStatus;
use App\Enums\ShipStatus;
use App\Models\CombatUrgentAlert;
use App\Models\GameRound;
use App\Models\PlayerMessage;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\Ship;
use App\Models\User;
use App\Services\Combat\CombatNotificationService;
use App\Services\War\BattleService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['galactic.war.battle.deterministic' => true]);
});

function combatNotifRound(): GameRound
{
    return GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Combat Notif Round',
        'start_at' => now()->subDay(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => GameRoundStatus::Active->value,
        'is_active' => true,
    ]);
}

function combatNotifCommander(): User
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
        'attack' => 50,
        'defense' => 40,
        'speed' => 10,
        'repair_cost_credits' => 10,
    ]);

    return $user;
}

test('defender receives under attack inbox and urgent alert when battle is created', function () {
    $round = combatNotifRound();
    $attacker = combatNotifCommander();
    $defender = combatNotifCommander();

    app(BattleService::class)->createAttack($attacker, $defender, $round);

    $message = PlayerMessage::query()
        ->where('user_id', $defender->id)
        ->where('combat_alert_type', CombatAlertType::UnderAttack->value)
        ->first();

    expect($message)->not->toBeNull()
        ->and($message->category)->toBe(CombatNotificationService::BATTLE_INBOX_CATEGORY)
        ->and($message->is_urgent)->toBeTrue()
        ->and($message->read_at)->toBeNull();

    expect(CombatUrgentAlert::query()->where('user_id', $defender->id)->whereNull('dismissed_at')->count())->toBe(1);

    expect(app(CombatNotificationService::class)->unreadBattleCount($defender))->toBe(1);
});

test('battle resolution creates per role battle report inbox rows', function () {
    $round = combatNotifRound();
    $attacker = combatNotifCommander();
    $defender = combatNotifCommander();

    $battle = app(BattleService::class)->createAttack($attacker, $defender, $round);
    app(BattleService::class)->launch($battle, $attacker);

    expect(PlayerMessage::query()
        ->where('user_id', $attacker->id)
        ->where('combat_alert_type', CombatAlertType::AttackResolved->value)
        ->exists())->toBeTrue();

    expect(PlayerMessage::query()
        ->where('user_id', $defender->id)
        ->where('combat_alert_type', CombatAlertType::DefenseResolved->value)
        ->exists())->toBeTrue();
});

test('opening full battle report marks battle inbox messages read', function () {
    $round = combatNotifRound();
    $attacker = combatNotifCommander();
    $defender = combatNotifCommander();

    $battle = app(BattleService::class)->createAttack($attacker, $defender, $round);
    app(BattleService::class)->launch($battle, $attacker);

    $this->actingAs($defender)
        ->get(route('battles.show', $battle))
        ->assertOk();

    expect(PlayerMessage::query()
        ->where('user_id', $defender->id)
        ->where('category', CombatNotificationService::BATTLE_INBOX_CATEGORY)
        ->whereNull('read_at')
        ->count())->toBe(0);
});

test('mark all battle reports read from inbox tab', function () {
    $round = combatNotifRound();
    $attacker = combatNotifCommander();
    $defender = combatNotifCommander();

    $battle = app(BattleService::class)->createAttack($attacker, $defender, $round);
    app(BattleService::class)->launch($battle, $attacker);

    $this->actingAs($defender)
        ->post(route('inbox.battle.mark-all-read'))
        ->assertRedirect(route('inbox.index', ['tab' => 'battle']));

    expect(app(CombatNotificationService::class)->unreadBattleCount($defender))->toBe(0);
});

test('inbox unread count endpoint returns battle subset', function () {
    $round = combatNotifRound();
    $attacker = combatNotifCommander();
    $defender = combatNotifCommander();

    app(BattleService::class)->createAttack($attacker, $defender, $round);

    $this->actingAs($defender)
        ->getJson(route('inbox.unread-count'))
        ->assertOk()
        ->assertJsonPath('unread_battle', 1);
});

test('duplicate under attack notifications are not created for same battle', function () {
    $round = combatNotifRound();
    $attacker = combatNotifCommander();
    $defender = combatNotifCommander();

    $battle = app(BattleService::class)->createAttack($attacker, $defender, $round);
    app(CombatNotificationService::class)->notifyUnderAttack($battle->fresh());

    expect(PlayerMessage::query()
        ->where('user_id', $defender->id)
        ->where('combat_alert_type', CombatAlertType::UnderAttack->value)
        ->count())->toBe(1);
});
