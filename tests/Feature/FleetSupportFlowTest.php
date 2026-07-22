<?php

use App\Enums\FleetSupportMissionStatus;
use App\Enums\GameRoundStatus;
use App\Enums\SectorDangerLevel;
use App\Enums\SectorResourceFocus;
use App\Enums\ShipStatus;
use App\Models\Fleet;
use App\Models\FleetSupportMission;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\RoundPlanetAssignment;
use App\Models\Sector;
use App\Models\Ship;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Alliances\AllianceActivationService;
use App\Services\Alliances\AllianceService;
use App\Services\Combat\FleetSupportSchedulingService;
use App\Services\Combat\FleetStrikeSchedulingService;
use App\Services\Fleet\FleetManagementService;
use App\Services\Queues\TimedQueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    app(\App\Services\Balance\GameBalanceService::class)->ensureDefaults();
});

function supportFlowRound(): GameRound
{
    return GameRound::query()->create([
        'sequence' => 1,
        'name' => 'Support Season',
        'start_at' => now()->subDay(),
        'end_at' => now()->addWeeks(4),
        'duration_weeks' => 4,
        'status' => GameRoundStatus::Active->value,
        'is_active' => true,
    ]);
}

function supportFlowCommander(string $name = 'Commander'): User
{
    $user = User::factory()->create(['name' => $name]);
    PlayerProfile::query()->create([
        'user_id' => $user->id,
        'commander_name' => $name,
        'faction_name' => 'Independent',
        'level' => 5,
        'experience' => 0,
        'current_day' => 1,
    ]);
    PlayerResource::query()->create(array_merge(
        canonicalPlayerResources(['electricity' => 5000, 'iron' => 5000, 'credits' => 5000]),
        ['user_id' => $user->id],
    ));

    return $user;
}

function supportFlowAlliance(Sector $sector, User $founder, User $member): void
{
    $founder->playerProfile?->update(['current_sector_id' => $sector->id]);
    $member->playerProfile?->update(['current_sector_id' => $sector->id]);

    $service = app(AllianceService::class);
    $activation = app(AllianceActivationService::class);
    $alliance = $service->create($founder, $sector, ['name' => 'Defense Pact', 'tag' => 'DEF']);
    $activation->pay($founder, $alliance);
    $service->join($member, $alliance);
}

test('allied commander can launch and station reinforcement', function () {
    $round = supportFlowRound();
    $sector = Sector::query()->create([
        'name' => 'Support Sector',
        'slug' => 'support-sector-'.uniqid(),
        'description' => 'Test',
        'danger_level' => SectorDangerLevel::Low,
        'resource_focus' => SectorResourceFocus::Balanced,
        'min_commander_level' => 1,
        'is_starting_sector' => true,
        'is_active' => true,
    ]);

    $supporter = supportFlowCommander('Supporter');
    $ally = supportFlowCommander('Ally');
    supportFlowAlliance($sector, $supporter, $ally);

    $supportPlanet = Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'Support Base',
        'slug' => 'support-base-'.uniqid(),
        'max_players' => 20,
        'is_active' => true,
    ]);
    $allyPlanet = Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'Ally Colony',
        'slug' => 'ally-colony-'.uniqid(),
        'max_players' => 20,
        'is_active' => true,
    ]);

    $supporterAssignment = RoundPlanetAssignment::query()->create([
        'user_id' => $supporter->id,
        'game_round_id' => $round->id,
        'planet_id' => $supportPlanet->id,
    ]);
    RoundPlanetAssignment::query()->create([
        'user_id' => $ally->id,
        'game_round_id' => $round->id,
        'planet_id' => $allyPlanet->id,
    ]);

    foreach (\App\Services\PlayerSetupService::STARTER_SHIPS as $ship) {
        Ship::query()->create(array_merge($ship, [
            'user_id' => $supporter->id,
            'game_round_id' => $round->id,
            'planet_id' => $supportPlanet->id,
        ]));
    }

    app(\App\Services\Fleet\FleetPageService::class)->present($supporter, $supporterAssignment);
    $fleet = app(FleetManagementService::class)->createFleet($supporter, $supportPlanet, 'Relief Wing');
    $class = Ship::query()->where('user_id', $supporter->id)->inHangar($supportPlanet->id)->value('ship_class');
    app(FleetManagementService::class)->assignShipsToFleet($supporter, $fleet, $class, 1);

    $mission = app(FleetSupportSchedulingService::class)->confirmReinforcement(
        $supporter,
        $fleet,
        $ally,
        $allyPlanet,
        $round,
    );

    expect($mission->status)->toBe(FleetSupportMissionStatus::EnRoute);

    TimedQueueItem::query()->where('id', $mission->timed_queue_item_id)->update(['completes_at' => now()->subMinute()]);
    app(TimedQueueService::class)->syncForUser($supporter->fresh());

    expect($mission->fresh()->status)->toBe(FleetSupportMissionStatus::Stationed);
});

test('fleet cannot attack while on support mission', function () {
    $round = supportFlowRound();
    $sector = Sector::query()->create([
        'name' => 'Block Sector',
        'slug' => 'block-sector-'.uniqid(),
        'description' => 'Test',
        'danger_level' => SectorDangerLevel::Low,
        'resource_focus' => SectorResourceFocus::Balanced,
        'min_commander_level' => 1,
        'is_starting_sector' => true,
        'is_active' => true,
    ]);

    $attacker = supportFlowCommander('Attacker');
    $defender = supportFlowCommander('Defender');
    supportFlowAlliance($sector, $attacker, $defender);

    $origin = Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'Origin',
        'slug' => 'origin-'.uniqid(),
        'max_players' => 20,
        'is_active' => true,
    ]);
    $target = Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'Target',
        'slug' => 'target-'.uniqid(),
        'max_players' => 20,
        'is_active' => true,
    ]);

    $assignment = RoundPlanetAssignment::query()->create([
        'user_id' => $attacker->id,
        'game_round_id' => $round->id,
        'planet_id' => $origin->id,
    ]);
    RoundPlanetAssignment::query()->create([
        'user_id' => $defender->id,
        'game_round_id' => $round->id,
        'planet_id' => $target->id,
    ]);

    foreach (\App\Services\PlayerSetupService::STARTER_SHIPS as $ship) {
        Ship::query()->create(array_merge($ship, [
            'user_id' => $attacker->id,
            'game_round_id' => $round->id,
            'planet_id' => $origin->id,
        ]));
    }

    app(\App\Services\Fleet\FleetPageService::class)->present($attacker, $assignment);
    $fleet = app(FleetManagementService::class)->createFleet($attacker, $origin, 'Guard');
    $class = Ship::query()->where('user_id', $attacker->id)->inHangar($origin->id)->value('ship_class');
    app(FleetManagementService::class)->assignShipsToFleet($attacker, $fleet, $class, 1);

    $mission = app(FleetSupportSchedulingService::class)->confirmReinforcement(
        $attacker,
        $fleet,
        $defender,
        $target,
        $round,
    );

    expect($mission)->toBeInstanceOf(FleetSupportMission::class);

    expect(fn () => app(FleetStrikeSchedulingService::class)->confirmAndSchedule(
        $attacker,
        $fleet->fresh(),
        $defender,
        $target,
        $round,
    ))->toThrow(\Illuminate\Validation\ValidationException::class);
});

test('fleet support page renders for assigned commander', function () {
    $round = supportFlowRound();
    $sector = Sector::query()->create([
        'name' => 'UI Sector',
        'slug' => 'ui-sector-'.uniqid(),
        'description' => 'Test',
        'danger_level' => SectorDangerLevel::Low,
        'resource_focus' => SectorResourceFocus::Balanced,
        'min_commander_level' => 1,
        'is_starting_sector' => true,
        'is_active' => true,
    ]);
    $user = supportFlowCommander('UI Cmd');
    $user->playerProfile?->update(['current_sector_id' => $sector->id]);
    $planet = Planet::query()->create([
        'sector_id' => $sector->id,
        'name' => 'UI World',
        'slug' => 'ui-world-'.uniqid(),
        'max_players' => 20,
        'is_active' => true,
    ]);
    RoundPlanetAssignment::query()->create([
        'user_id' => $user->id,
        'game_round_id' => $round->id,
        'planet_id' => $planet->id,
    ]);

    $this->actingAs($user)
        ->get(route('planets.fleet-support', $planet))
        ->assertOk()
        ->assertSee(__('Support & interception'));
});
