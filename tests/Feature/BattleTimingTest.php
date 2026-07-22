<?php

use App\Enums\BattleStatus;
use App\Models\User;
use App\Services\Balance\GameBalanceService;
use App\Services\Combat\BattleService;
use Database\Seeders\GameBalanceSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(GameBalanceSettingsSeeder::class);
});

test('battle launch sets defense and resolve timestamps from balance defaults', function () {
    Carbon::setTestNow('2026-07-21 12:00:00');

    $attacker = battleTestPlayer('Attacker');
    $defender = battleTestPlayer('Defender');
    battleTestShips($attacker, 2);

    $battle = app(BattleService::class)->launch($attacker, $defender, 1);

    expect($battle->status)->toBe(BattleStatus::DefenseOpen)
        ->and($battle->launched_at->eq(Carbon::parse('2026-07-21 12:00:00')))->toBeTrue()
        ->and($battle->defense_deadline_at->eq(Carbon::parse('2026-07-21 14:00:00')))->toBeTrue()
        ->and($battle->resolves_at->eq(Carbon::parse('2026-07-21 16:00:00')))->toBeTrue()
        ->and($battle->balance_snapshot['combat.attack_duration_minutes'])->toBe(240)
        ->and($battle->balance_snapshot['combat.defense_window_minutes'])->toBe(120);
});

test('lifecycle locks defense after deadline and resolves via command', function () {
    Carbon::setTestNow('2026-07-21 12:00:00');

    $attacker = battleTestPlayer('Attacker');
    $defender = battleTestPlayer('Defender');
    battleTestShips($attacker, 1);
    battleTestShips($defender, 1);

    $battle = app(BattleService::class)->launch($attacker, $defender, 1);
    app(BattleService::class)->commitDefense($battle, $defender, 1);

    Carbon::setTestNow('2026-07-21 14:30:00');
    $battle = app(BattleService::class)->syncLifecycle($battle->fresh());
    expect($battle->status)->toBe(BattleStatus::Locked);

    Carbon::setTestNow('2026-07-21 16:05:00');
    $this->artisan('battles:resolve-due')->assertSuccessful();

    $battle->refresh();
    expect($battle->status)->toBe(BattleStatus::Resolved)
        ->and($battle->resolved_at)->not->toBeNull();
});

test('ship commitment reserves hulls across active battles', function () {
    $attacker = battleTestPlayer('Attacker');
    $defender = battleTestPlayer('Defender');
    $other = battleTestPlayer('Other');
    battleTestShips($attacker, 2);

    app(BattleService::class)->launch($attacker, $defender, 2);

    $service = app(\App\Services\Combat\ShipCommitmentService::class);
    expect($service->availableShipCount($attacker))->toBe(0);

    expect(fn () => app(BattleService::class)->launch($attacker, $other, 1))
        ->toThrow(InvalidArgumentException::class);
});
