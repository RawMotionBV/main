<?php

use App\Models\MarketTransaction;
use App\Services\Balance\GameBalanceService;
use App\Services\Market\MarketTradeService;
use App\Support\ResourceMap;
use Database\Seeders\GameBalanceSettingsSeeder;

beforeEach(function () {
    $this->seed(GameBalanceSettingsSeeder::class);
});

test('valid trade executes', function () {
    $user = battleTestPlayer('Trader One');

    $trade = app(MarketTradeService::class)->execute($user, 'iron', 10, 'electricity');

    $user->playerResource->refresh();

    expect($trade)->toBeInstanceOf(MarketTransaction::class)
        ->and($user->playerResource->iron)->toBe(490)
        ->and($user->playerResource->electricity)->toBeGreaterThan(1000)
        ->and($trade->received_amount)->toBeGreaterThan(0);
});

test('storage cap is respected', function () {
    $user = battleTestPlayer('Trader Two');
    $user->playerResource->update([
        'electricity' => 1_000,
        'iron' => 500,
        'iridium' => 98,
        'gas' => 100,
    ]);

    app(GameBalanceService::class)->set('economy.planet_base_caps', ['v' => [
        ResourceMap::ELECTRICITY => 5_000,
        ResourceMap::IRON => 2_500,
        ResourceMap::IRIDIUM => 100,
        ResourceMap::GAS => 1_200,
    ]]);

    $trade = app(MarketTradeService::class)->execute($user, 'iron', 10, 'iridium');

    $user->playerResource->refresh();

    expect($user->playerResource->iron)->toBe(490)
        ->and($user->playerResource->iridium)->toBe(100)
        ->and($trade->received_amount)->toBe(2)
        ->and($trade->rate_snapshot_json['quoted_received_amount'])->toBeGreaterThan(2);
});

test('insufficient balance is rejected', function () {
    $user = battleTestPlayer('Trader Three');

    expect(fn () => app(MarketTradeService::class)->execute($user, 'gas', 1_000, 'electricity'))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});

test('same resource trade is blocked', function () {
    $user = battleTestPlayer('Trader Four');

    expect(fn () => app(MarketTradeService::class)->execute($user, 'electricity', 10, 'electricity'))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});
