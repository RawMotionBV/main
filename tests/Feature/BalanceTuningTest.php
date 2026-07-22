<?php

use App\Models\GameBalanceSettingRevision;
use App\Models\Role;
use App\Models\User;
use App\Services\Balance\BalanceSimulationService;
use App\Services\Balance\GameBalanceService;
use App\Support\AdminRole;
use Database\Seeders\GameBalanceSettingsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(GameBalanceSettingsSeeder::class);
});

test('admin balance update creates revision and applies to galactic settings', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('name', AdminRole::BALANCE_MANAGER)->firstOrFail());

    $response = $this->actingAs($user)->put(route('admin.balance-settings.update'), [
        'settings' => [
            'war.fleet_strike.victory_ratio' => '1.15',
        ],
    ]);

    $response->assertRedirect();

    expect(app(GameBalanceService::class)->get('war.fleet_strike.victory_ratio'))->toBe(1.15)
        ->and(\App\Support\GalacticSettings::get('war.fleet_strike.victory_ratio'))->toBe(1.15)
        ->and(GameBalanceSettingRevision::query()->where('key', 'war.fleet_strike.victory_ratio')->exists())->toBeTrue();
});

test('balance simulation returns aggregate win rates', function () {
    $result = app(BalanceSimulationService::class)->simulateFleetStrike([
        'attacker_power' => 800,
        'defender_power' => 200,
        'iterations' => 20,
        'overrides' => ['war.fleet_strike.victory_ratio' => 1.01],
    ]);

    expect($result['aggregate']['iterations'])->toBe(20)
        ->and($result['aggregate']['wins'])->toBeGreaterThan(0)
        ->and($result['settings_used']['war.fleet_strike.victory_ratio'])->toBe(1.01);
});

test('combat snapshot includes tunable fleet strike keys', function () {
    $snapshot = app(GameBalanceService::class)->combatSnapshot();

    expect($snapshot)->toHaveKeys([
        'war.fleet_strike.victory_ratio',
        'war.fleet_strike.loss_fractions',
        'war.fleet_support.interception_power_ratio',
    ]);
});
