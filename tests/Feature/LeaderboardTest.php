<?php

use App\Enums\AllianceRole;
use App\Models\Alliance;
use App\Models\AllianceMember;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\PlayerRoundScore;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use App\Services\War\LeaderboardService;
use App\Services\War\PlayerRoundScoreService;
use App\Services\War\SoloPlanetAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('leaderboards order players by points name and id', function () {
    $round = GameRound::query()->create([
        'name' => 'LB Season',
        'start_at' => now(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);

    $alpha = User::factory()->create(['name' => 'Alpha']);
    $beta = User::factory()->create(['name' => 'Beta']);
    foreach ([$alpha, $beta] as $user) {
        PlayerProfile::query()->create([
            'user_id' => $user->id,
            'commander_name' => $user->name,
            'faction_name' => 'Independent',
            'level' => 1,
            'experience' => 0,
            'current_day' => 1,
        ]);
        PlayerResource::query()->create(['user_id' => $user->id, 'credits' => 0, 'iron' => 0, 'crystal' => 0, 'gas' => 0]);
    }

    $scores = app(PlayerRoundScoreService::class);
    $scores->applyDelta($alpha, $round, 100, 'test', []);
    $scores->applyDelta($beta, $round, 100, 'test', []);

    $board = app(LeaderboardService::class)->playerBoard($round, 10);

    expect($board->first()->name)->toBe('Alpha')
        ->and($board->last()->name)->toBe('Beta');
});

test('alliance board sums member points only', function () {
    $round = GameRound::query()->create([
        'name' => 'Alliance LB',
        'start_at' => now(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);

    $u1 = User::factory()->create();
    $u2 = User::factory()->create();
    foreach ([$u1, $u2] as $user) {
        PlayerProfile::query()->create([
            'user_id' => $user->id,
            'commander_name' => 'C',
            'faction_name' => 'Independent',
            'level' => 1,
            'experience' => 0,
            'current_day' => 1,
        ]);
        PlayerResource::query()->create(['user_id' => $user->id, 'credits' => 0, 'iron' => 0, 'crystal' => 0, 'gas' => 0]);
    }

    $alliance = Alliance::query()->create(['name' => 'Red Team', 'game_round_id' => $round->id]);
    AllianceMember::query()->create(['alliance_id' => $alliance->id, 'user_id' => $u1->id, 'role' => AllianceRole::Leader->value]);
    AllianceMember::query()->create(['alliance_id' => $alliance->id, 'user_id' => $u2->id, 'role' => AllianceRole::Operative->value]);

    $scores = app(PlayerRoundScoreService::class);
    $scores->applyDelta($u1, $round, 40, 'test', []);
    $scores->applyDelta($u2, $round, 60, 'test', []);

    $expected = (int) PlayerRoundScore::query()->where('game_round_id', $round->id)->sum('points');
    $row = app(LeaderboardService::class)->allianceBoard($round, 5)->first();

    expect($row->points)->toBe($expected);
});

test('solo planet assignment respects capacity', function () {
    $round = GameRound::query()->create([
        'name' => 'Planet pool',
        'start_at' => now(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);

    $planet = Planet::query()->create([
        'name' => 'Tiny World',
        'slug' => 'tiny-world',
        'max_players' => 1,
        'is_active' => false,
    ]);

    Planet::query()->create([
        'name' => 'Open World',
        'slug' => 'open-world',
        'max_players' => 20,
        'is_active' => true,
    ]);

    $first = User::factory()->create();
    $second = User::factory()->create();
    foreach ([$first, $second] as $user) {
        PlayerProfile::query()->create([
            'user_id' => $user->id,
            'commander_name' => 'C',
            'faction_name' => 'Independent',
            'level' => 1,
            'experience' => 0,
            'current_day' => 1,
        ]);
        PlayerResource::query()->create(['user_id' => $user->id, 'credits' => 0, 'iron' => 0, 'crystal' => 0, 'gas' => 0]);
    }

    $svc = app(SoloPlanetAssignmentService::class);
    $a = $svc->ensureAssigned($first, $round);
    $b = $svc->ensureAssigned($second, $round);

    expect($a->planet_id)->not->toBe($planet->id)
        ->and(RoundPlanetAssignment::query()->where('planet_id', $planet->id)->count())->toBe(0);
});

test('planet board sums assigned player points', function () {
    $round = GameRound::query()->create([
        'name' => 'Planet LB',
        'start_at' => now(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => 'active',
        'is_active' => true,
    ]);

    $planet = Planet::query()->create(['name' => 'Pool A', 'slug' => 'pool-a', 'is_active' => true]);
    $user = User::factory()->create();
    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => 'C',
        'faction_name' => 'Independent',
        'level' => 1,
        'experience' => 0,
        'current_day' => 1,
    ]);
    PlayerResource::query()->create(['user_id' => $user->id, 'credits' => 0, 'iron' => 0, 'crystal' => 0, 'gas' => 0]);

    RoundPlanetAssignment::query()->create([
        'user_id' => $user->id,
        'game_round_id' => $round->id,
        'planet_id' => $planet->id,
    ]);

    $scores = app(PlayerRoundScoreService::class);
    $scores->ensureScore($user, $round);
    $scores->applyDelta($user, $round, 77, 'test', []);

    $playerPoints = (int) PlayerRoundScore::query()->where('user_id', $user->id)->value('points');
    $row = app(LeaderboardService::class)->planetBoard($round, 5)->first();

    expect($row->points)->toBe($playerPoints)->and($row->name)->toBe('Pool A');
});
