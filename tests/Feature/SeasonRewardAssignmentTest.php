<?php

use App\Models\GameRound;
use App\Models\GameRoundArchive;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\Role;
use App\Models\SeasonRewardGrant;
use App\Models\User;
use App\Services\GameRounds\RoundEndSnapshotBuilder;
use App\Services\GameRounds\SeasonRewardAssignmentService;
use App\Support\AdminRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('rollover archive stores rich snapshot from builder', function () {
    $round = GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Season 1',
        'start_at' => now()->subWeeks(4),
        'end_at' => now(),
        'duration_weeks' => 4,
        'status' => 'completed',
        'is_active' => false,
    ]);

    $user = User::factory()->create(['name' => 'Ace']);
    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => 'Ace',
        'faction_name' => 'Independent',
        'level' => 5,
        'experience' => 100,
        'current_day' => 1,
    ]);
    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(['electricity' => 9000]),
        ['user_id' => $user->id]
    ));

    $summary = app(RoundEndSnapshotBuilder::class)->build($round);

    $archive = GameRoundArchive::query()->create([
        'game_round_id' => $round->id,
        'archived_at' => now(),
        'report_finalized_at' => now(),
        'summary' => $summary,
        'reset_report' => ['ok' => true],
    ]);

    expect($archive->summary)->toHaveKey('standings_snapshot')
        ->and($archive->summary['highlights']['champion']['name'])->toBe('Ace');
});

test('season reward assignment is idempotent per round', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::SUPER_ADMIN)->firstOrFail());

    $round = GameRound::query()->create([
        'sequence' => 2,
        'name' => 'Season 2',
        'start_at' => now()->subWeeks(4),
        'end_at' => now(),
        'duration_weeks' => 4,
        'status' => 'completed',
        'is_active' => false,
    ]);

    $winner = User::factory()->create(['name' => 'Winner']);
    PlayerProfile::query()->create([
        'user_id' => $winner->id,
        'commander_name' => 'Winner',
        'faction_name' => 'Independent',
        'level' => 10,
        'experience' => 500,
        'current_day' => 1,
    ]);
    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(['electricity' => 50000]),
        ['user_id' => $winner->id]
    ));

    $summary = app(RoundEndSnapshotBuilder::class)->build($round);
    $archive = GameRoundArchive::query()->create([
        'game_round_id' => $round->id,
        'archived_at' => now(),
        'report_finalized_at' => now(),
        'summary' => $summary,
        'reset_report' => [],
    ]);

    $service = app(SeasonRewardAssignmentService::class);
    $first = $service->assign($archive, $admin, 'GRANT_REWARDS');
    expect($first['granted'])->toBeGreaterThan(0);

    $archive->refresh();
    expect($archive->rewards_assigned_at)->not->toBeNull();

    $electricityAfterFirst = PlayerResource::query()->where('user_id', $winner->id)->value('electricity');

    expect(fn () => $service->assign($archive->fresh(), $admin, 'GRANT_REWARDS'))
        ->toThrow(\Illuminate\Validation\ValidationException::class);

    expect(PlayerResource::query()->where('user_id', $winner->id)->value('electricity'))->toBe($electricityAfterFirst);
    expect(SeasonRewardGrant::query()->where('game_round_id', $round->id)->count())->toBeGreaterThan(0);
});

test('admin can open season reports index', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('name', AdminRole::SUPER_ADMIN)->firstOrFail());

    $this->actingAs($user)->get(route('admin.season-reports.index'))->assertOk();
});
