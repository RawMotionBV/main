<?php

use App\Models\GameRound;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\Sector;
use App\Models\User;
use App\Services\Alliances\AllianceActivationService;
use App\Services\Alliances\AllianceService;
use App\Enums\GameRoundSeasonPhase;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function allianceTestRound(): GameRound
{
    return GameRound::query()->create([
        'sequence' => 99,
        'name' => 'Alliance Membership Season',
        'start_at' => now()->subDay(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
        'season_phase' => GameRoundSeasonPhase::PreSeason->value,
        'active_season_start_at' => now()->addWeek(),
    ]);
}

function allianceTestSector(): Sector
{
    return Sector::query()->create([
        'name' => 'Membership Prime',
        'slug' => 'membership-prime',
        'description' => 'Test sector',
        'danger_level' => 'low',
        'resource_focus' => 'iron',
        'is_active' => true,
    ]);
}

function allianceTestPlayer(Sector $sector, string $suffix = '1'): User
{
    $user = User::factory()->create(['email' => "alliance-mem-{$suffix}@test.local"]);
    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'current_sector_id' => $sector->id,
        'commander_name' => 'Cmd '.$suffix,
        'faction_name' => 'Independent',
        'level' => 2,
        'current_day' => 1,
    ]);
    PlayerResource::query()->create(['user_id' => $user->id, 'credits' => 5000, 'iron' => 0, 'crystal' => 0, 'gas' => 0]);

    return $user;
}

test('player can belong to only one alliance per round', function () {
    allianceTestRound();
    $sector = allianceTestSector();
    $founder = allianceTestPlayer($sector, 'f');
    $member = allianceTestPlayer($sector, 'm');
    $otherFounder = allianceTestPlayer($sector, 'o');

    $service = app(AllianceService::class);
    $activation = app(AllianceActivationService::class);

    $a1 = $service->create($founder, $sector, ['name' => 'Alpha Fleet', 'tag' => 'ALP']);
    $activation->pay($founder, $a1);

    $a2 = $service->create($otherFounder, $sector, ['name' => 'Beta Wing', 'tag' => 'BETA']);
    $activation->pay($otherFounder, $a2);

    $service->join($member, $a1);

    expect(fn () => $service->join($member, $a2))
        ->toThrow(Illuminate\Validation\ValidationException::class);
});

test('alliance caps membership at twenty with lock', function () {
    allianceTestRound();
    $sector = allianceTestSector();
    $founder = allianceTestPlayer($sector, 'lead');

    $service = app(AllianceService::class);
    $activation = app(AllianceActivationService::class);
    $alliance = $service->create($founder, $sector, ['name' => 'Full House', 'tag' => 'FULL']);
    $activation->pay($founder, $alliance);

    for ($i = 1; $i <= 19; $i++) {
        $u = allianceTestPlayer($sector, (string) $i);
        $service->join($u, $alliance->fresh());
    }

    $alliance->refresh();
    expect($alliance->member_count)->toBe(20);

    $extra = allianceTestPlayer($sector, 'x');
    expect(fn () => $service->join($extra, $alliance))
        ->toThrow(Illuminate\Validation\ValidationException::class);
});
