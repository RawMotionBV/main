<?php

use App\Enums\GameRoundSeasonPhase;
use App\Models\Alliance;
use App\Models\AllianceAuditLog;
use App\Models\GameRound;
use App\Models\PlayerProfile;
use App\Models\Role;
use App\Models\Sector;
use App\Models\User;
use App\Services\Alliances\AllianceActivationService;
use App\Services\Alliances\AllianceLeaderboardService;
use App\Services\Alliances\AllianceService;
use App\Services\Alliances\AllianceSupportTroopService;
use App\Services\Alliances\GameRoundSeasonPhaseService;
use App\Services\Alliances\PlayerRoundScoreService;
use App\Support\AdminRole;
use App\Support\AlliancePermission;
use App\Enums\AllianceRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createPreSeasonRound(): GameRound
{
    $start = now()->startOfDay();

    return GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Season Test',
        'start_at' => $start,
        'end_at' => $start->copy()->addWeeks(5),
        'duration_weeks' => 5,
        'status' => 'active',
        'is_active' => true,
        'season_phase' => GameRoundSeasonPhase::PreSeason->value,
        'active_season_start_at' => $start->copy()->addWeek(),
    ]);
}

function playerWithSector(Sector $sector): User
{
    $user = User::factory()->create();
    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'current_sector_id' => $sector->id,
        'commander_name' => $user->name,
        'faction_name' => 'Independent',
        'level' => 1,
        'experience' => 120,
        'current_day' => 1,
    ]);

    return $user;
}

test('alliance permission matrix grants leader activation pay', function () {
    expect(AlliancePermission::allows(AllianceRole::Leader, AlliancePermission::PAY_ACTIVATION))->toBeTrue()
        ->and(AlliancePermission::allows(AllianceRole::Operative, AlliancePermission::PAY_ACTIVATION))->toBeFalse();
});

test('founder can create activate and recruit during pre-season', function () {
    $round = createPreSeasonRound();
    $sector = Sector::query()->create([
        'name' => 'Test Prime',
        'slug' => 'test-prime',
        'description' => 'Test sector',
        'danger_level' => 'low',
        'resource_focus' => 'iron',
        'is_active' => true,
    ]);

    $founder = playerWithSector($sector);
    $ally = playerWithSector($sector);

    $service = app(AllianceService::class);
    $alliance = $service->create($founder, $sector, ['name' => 'Star Coalition', 'tag' => 'STAR']);

    app(AllianceActivationService::class)->pay($founder, $alliance);

    $service->join($ally, $alliance->fresh());

    expect($alliance->fresh()->isActivated())->toBeTrue()
        ->and($alliance->activeMembers()->count())->toBe(2);

    $this->actingAs($founder)->get(route('alliances.index'))->assertOk();
});

test('membership locks when active season starts', function () {
    $round = createPreSeasonRound();
    $sector = Sector::query()->create([
        'name' => 'Lock World',
        'slug' => 'lock-world',
        'description' => 'Test sector',
        'danger_level' => 'low',
        'resource_focus' => 'iron',
        'is_active' => true,
    ]);

    $founder = playerWithSector($sector);
    $latecomer = playerWithSector($sector);

    $service = app(AllianceService::class);
    $alliance = $service->create($founder, $sector, ['name' => 'Lock Guild', 'tag' => 'LOCK']);
    app(AllianceActivationService::class)->pay($founder, $alliance);

    $round->update(['active_season_start_at' => now()->subMinute()]);
    app(GameRoundSeasonPhaseService::class)->syncRound($round->fresh());

    expect($round->fresh()->isMembershipLocked())->toBeTrue();

    expect(fn () => $service->join($latecomer, $alliance->fresh()))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});

test('leaderboard sums player round scores with tie-break by activation time', function () {
    $round = createPreSeasonRound();
    $sector = Sector::query()->create([
        'name' => 'Rank World',
        'slug' => 'rank-world',
        'description' => 'Test sector',
        'danger_level' => 'low',
        'resource_focus' => 'iron',
        'is_active' => true,
    ]);

    $aFounder = playerWithSector($sector);
    $bFounder = playerWithSector($sector);

    $scores = app(PlayerRoundScoreService::class);
    $scores->setScore($aFounder, $round, 100);
    $scores->setScore($bFounder, $round, 50);

    $service = app(AllianceService::class);
    $alpha = $service->create($aFounder, $sector, ['name' => 'Alpha', 'tag' => 'AAA']);
    $beta = $service->create($bFounder, $sector, ['name' => 'Beta', 'tag' => 'BBB']);

    app(AllianceActivationService::class)->pay($aFounder, $alpha);
    $alpha->update(['activation_paid_at' => now()->subHour()]);
    app(AllianceActivationService::class)->pay($bFounder, $beta);
    $beta->update(['activation_paid_at' => now()]);

    $board = app(AllianceLeaderboardService::class)->forRound($round, $sector->id);

    expect($board->count())->toBe(2);
    $tags = $board->pluck('alliance.tag')->all();
    expect($tags[0])->toBe('AAA')
        ->and($board->first()['points'])->toBe(100);
});

test('operative can pledge support troops v1', function () {
    $round = createPreSeasonRound();
    $sector = Sector::query()->create([
        'name' => 'Troop World',
        'slug' => 'troop-world',
        'description' => 'Test sector',
        'danger_level' => 'low',
        'resource_focus' => 'iron',
        'is_active' => true,
    ]);

    $founder = playerWithSector($sector);
    $service = app(AllianceService::class);
    $alliance = $service->create($founder, $sector, ['name' => 'Troopers', 'tag' => 'TRP']);
    app(AllianceActivationService::class)->pay($founder, $alliance);

    $pledge = app(AllianceSupportTroopService::class)->pledge($founder, $alliance->fresh(), 25);

    expect($pledge->troop_count)->toBe(25)
        ->and(AllianceAuditLog::query()->where('action', 'support_troops.pledged')->exists())->toBeTrue();
});

test('game admin can browse alliance admin index', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::GAME_ADMIN)->firstOrFail());

    $this->actingAs($admin)->get(route('admin.alliances.index'))->assertOk();
});

test('fleet captain cannot demote supreme commander', function () {
    $round = createPreSeasonRound();
    $sector = Sector::query()->create([
        'name' => 'Hierarchy Prime',
        'slug' => 'hierarchy-prime',
        'description' => 'Test sector',
        'danger_level' => 'low',
        'resource_focus' => 'iron',
        'is_active' => true,
    ]);

    $leader = playerWithSector($sector);
    $captain = playerWithSector($sector);

    $service = app(AllianceService::class);
    $activation = app(AllianceActivationService::class);

    $alliance = $service->create($leader, $sector, ['name' => 'Chain of Command', 'tag' => 'COC']);
    $activation->pay($leader, $alliance);
    $service->join($captain, $alliance->fresh());

    $service->changeMemberRole($leader, $alliance->fresh(), $captain, AllianceRole::FleetCommander);

    expect(fn () => $service->changeMemberRole(
        $captain,
        $alliance->fresh(),
        $leader,
        AllianceRole::Operative,
    ))->toThrow(\Illuminate\Validation\ValidationException::class);
});

test('preseason create targets active registration round', function () {
    $round = createPreSeasonRound();
    $sector = Sector::query()->create([
        'name' => 'Reg World',
        'slug' => 'reg-world',
        'description' => 'Test sector',
        'danger_level' => 'low',
        'resource_focus' => 'iron',
        'is_active' => true,
    ]);

    $founder = playerWithSector($sector);
    $alliance = app(AllianceService::class)->create($founder, $sector, ['name' => 'Reg Squad', 'tag' => 'REG']);

    expect($alliance->game_round_id)->toBe($round->id)
        ->and(GameRound::registrationRound()?->id)->toBe($round->id);
});
