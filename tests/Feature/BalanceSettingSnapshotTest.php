<?php

use App\Services\Balance\GameBalanceService;
use App\Services\Combat\BattleService;
use App\Support\ResourceMap;
use Database\Seeders\GameBalanceSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(GameBalanceSettingsSeeder::class);
});

test('active battle keeps launch balance snapshot when global settings change', function () {
    Carbon::setTestNow('2026-07-21 10:00:00');

    $attacker = battleTestPlayer('Attacker');
    $defender = battleTestPlayer('Defender');
    battleTestShips($attacker, 1);

    $battle = app(BattleService::class)->launch($attacker, $defender, 1);
    $originalResolves = $battle->resolves_at->copy();

    $balance = app(GameBalanceService::class);
    $balance->set('combat.attack_duration_minutes', ['v' => 30]);
    $balance->set('combat.defense_window_minutes', ['v' => 5]);

    expect($balance->get('combat.attack_duration_minutes'))->toBe(30);

    $battle->refresh();

    expect($battle->balance_snapshot['combat.attack_duration_minutes'])->toBe(240)
        ->and($battle->balance_snapshot['combat.defense_window_minutes'])->toBe(120)
        ->and($battle->resolves_at->eq($originalResolves))->toBeTrue()
        ->and($battle->defense_deadline_at->eq(Carbon::parse('2026-07-21 12:00:00')))->toBeTrue();
});

test('resolver reads loot cap from battle snapshot not live settings', function () {
    $balance = app(GameBalanceService::class);

    $attacker = battleTestPlayer('Attacker');
    $defender = battleTestPlayer('Defender');
    battleTestShips($attacker, 3);
    battleTestShips($defender, 1);

    $defender->playerResource->update(['electricity' => 10_000]);

    Carbon::setTestNow('2026-07-21 08:00:00');
    $battle = app(BattleService::class)->launch($attacker, $defender, 2);

    expect($battle->snapshotValue('loot.max_percent_per_resource'))->toBe(25);

    $balance->set('loot.max_percent_per_resource', ['v' => 5]);
    expect($balance->get('loot.max_percent_per_resource'))->toBe(5);

    Carbon::setTestNow('2026-07-21 12:30:00');
    app(BattleService::class)->resolve($battle->fresh());

    $battle->refresh();
    expect($battle->snapshotValue('loot.max_percent_per_resource'))->toBe(25);

    $loot = $battle->participants()->where('user_id', $attacker->id)->first()?->loot_applied ?? [];
    expect($loot[ResourceMap::ELECTRICITY] ?? 0)->toBeGreaterThan(1000);
});
