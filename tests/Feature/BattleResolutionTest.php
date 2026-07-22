<?php

use App\Enums\ShipStatus;
use App\Enums\AllianceRole;
use App\Models\Alliance;
use App\Models\AllianceMember;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\PlayerProfile;
use App\Models\PlayerResearch;
use App\Models\PlayerResource;
use App\Models\PlayerRoundScore;
use App\Models\Ship;
use App\Models\User;
use App\Services\War\BattleService;
use App\Services\War\LeaderboardService;
use App\Services\War\PlayerRoundScoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['galactic.war.battle.deterministic' => true]);
});

function warActiveRound(): GameRound
{
    return GameRound::query()->create([
        'sequence' => 1,
        'name' => 'War Season',
        'start_at' => now()->subDay(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);
}

function warCommanderWithFleet(int $attack = 50, int $defense = 40): User
{
    $user = User::factory()->create();
    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => $user->name,
        'faction_name' => 'Independent',
        'level' => 3,
        'experience' => 0,
        'current_day' => 1,
    ]);
    PlayerResource::query()->create([
        'user_id' => $user->id,
        'credits' => 500,
        'iron' => 0,
        'crystal' => 0,
        'gas' => 0,
    ]);
    Ship::query()->create([
        'user_id' => $user->id,
        'name' => 'Test Hull',
        'ship_class' => 'Strike Fighter',
        'status' => ShipStatus::Idle,
        'health' => 100,
        'attack' => $attack,
        'defense' => $defense,
        'speed' => 10,
        'repair_cost_credits' => 100,
    ]);

    return $user;
}

test('battle resolution applies research attack bonus and score deltas', function () {
    $round = warActiveRound();
    $attacker = warCommanderWithFleet(80, 10);
    $defender = warCommanderWithFleet(10, 10);

    PlayerResearch::query()->create([
        'user_id' => $attacker->id,
        'research_key' => 'ground_rockets',
        'level' => 2,
    ]);

    $scores = app(PlayerRoundScoreService::class);
    $scores->ensureScore($attacker, $round);
    $scores->ensureScore($defender, $round);
    $attackerBefore = PlayerRoundScore::query()->where('user_id', $attacker->id)->value('points');

    $battleService = app(BattleService::class);
    $battle = $battleService->createAttack($attacker, $defender, $round);
    $resolved = $battleService->launch($battle, $attacker);

    expect($resolved->status->value)->toBe('resolved')
        ->and($resolved->winner_side?->value)->toBe('attackers');

    $attackerAfter = PlayerRoundScore::query()->where('user_id', $attacker->id)->value('points');
    expect($attackerAfter)->toBe($attackerBefore + (int) config('galactic.war.battle.win_points'));
});

test('support defender must share alliance', function () {
    $round = warActiveRound();
    $attacker = warCommanderWithFleet();
    $defender = warCommanderWithFleet();
    $outsider = warCommanderWithFleet();

    $alliance = Alliance::query()->create(['name' => 'Alpha Wing', 'game_round_id' => $round->id]);
    AllianceMember::query()->create(['alliance_id' => $alliance->id, 'user_id' => $defender->id, 'role' => AllianceRole::Leader->value]);
    AllianceMember::query()->create(['alliance_id' => $alliance->id, 'user_id' => $outsider->id, 'role' => AllianceRole::Operative->value]);

    $battleService = app(BattleService::class);
    $battle = $battleService->createAttack($attacker, $defender, $round);

    $battleService->joinDefense($battle, $outsider);
    $battle->refresh()->load('participants');

    expect($battle->participants)->toHaveCount(3);
});

test('co-attacker joins pending group attack', function () {
    $round = warActiveRound();
    $primary = warCommanderWithFleet(60, 20);
    $ally = warCommanderWithFleet(40, 20);
    $defender = warCommanderWithFleet(5, 5);

    $battleService = app(BattleService::class);
    $battle = $battleService->createAttack($primary, $defender, $round);
    $battleService->joinAttack($battle, $ally);

    expect($battle->fresh()->participants)->toHaveCount(3);
});
