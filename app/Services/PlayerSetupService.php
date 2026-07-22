<?php

namespace App\Services;

use App\Enums\ShipStatus;
use App\Models\EventLog;
use App\Models\GameRound;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\Sector;
use App\Models\Ship;
use App\Models\User;
use App\Services\FactionReputationService;
use App\Services\OnboardingService;
use App\Services\SectorLocationService;
use Illuminate\Support\Facades\DB;

class PlayerSetupService
{
    public function __construct(
        private SectorLocationService $sectorLocationService,
        private FactionReputationService $factionReputationService,
        private OnboardingService $onboardingService,
    ) {}
    public const DEFAULT_FACTION = 'Terran Vanguard';

    /**
     * @return array{iron: int, iridium: int, uranium: int, sulfur: int, gas: int, electricity: int}
     */
    public static function starterResources(): array
    {
        return config('galactic.starter_resources', [
            'credits' => 800,
            'iron' => 200,
            'crystal' => 100,
            'gas' => 50,
        ]);
    }

    /**
     * @var list<array{
     *     name: string,
     *     ship_class: string,
     *     status: ShipStatus,
     *     health: int,
     *     attack: int,
     *     defense: int,
     *     speed: int,
     *     repair_cost_credits: int
     * }>
     */
    public const STARTER_SHIPS = [
        [
            'name' => 'CSV Pioneer',
            'ship_class' => 'Scout Corvette',
            'status' => ShipStatus::Idle,
            'health' => 80,
            'attack' => 15,
            'defense' => 20,
            'speed' => 90,
            'repair_cost_credits' => 150,
        ],
        [
            'name' => 'ISS Valkyrie',
            'ship_class' => 'Strike Fighter',
            'status' => ShipStatus::Idle,
            'health' => 100,
            'attack' => 35,
            'defense' => 25,
            'speed' => 70,
            'repair_cost_credits' => 220,
        ],
        [
            'name' => 'HSS Miner-01',
            'ship_class' => 'Industrial Hauler',
            'status' => ShipStatus::Idle,
            'health' => 120,
            'attack' => 5,
            'defense' => 40,
            'speed' => 40,
            'repair_cost_credits' => 180,
        ],
    ];

    /**
     * Create default game records for a newly registered commander.
     */
    public function setup(User $user): void
    {
        if ($user->playerProfile()->exists()) {
            return;
        }

        DB::transaction(function () use ($user): void {
            PlayerProfile::query()->create([
                'user_id' => $user->id,
                'commander_name' => $user->name,
                'faction_name' => self::DEFAULT_FACTION,
                'level' => 1,
                'current_day' => 1,
            ]);

            PlayerResource::query()->create([
                'user_id' => $user->id,
                'game_round_id' => GameRound::active()?->id,
                ...self::starterResources(),
                'last_synced_at' => now(),
            ]);

            foreach (self::STARTER_SHIPS as $ship) {
                $ship['repair_cost_credits'] = config(
                    'galactic.starter_ship_repairs.'.$ship['ship_class'],
                    $ship['repair_cost_credits'],
                );

                Ship::query()->create([
                    'user_id' => $user->id,
                    'game_round_id' => GameRound::active()?->id,
                    ...$ship,
                ]);
            }

            $this->seedStarterEventLogs($user);

            $startingSector = Sector::query()
                ->where('is_starting_sector', true)
                ->where('is_active', true)
                ->first();

            if ($startingSector !== null) {
                $this->sectorLocationService->assignSector(
                    $user,
                    $startingSector,
                    logTravel: false,
                    logDiscovery: true,
                );
            }

            $this->factionReputationService->ensureInitialized($user);

            $this->onboardingService->initializeForNewCommander($user);
        });
    }

    private function seedStarterEventLogs(User $user): void
    {
        $baseTime = now();

        $entries = [
            [
                'category' => 'system',
                'title' => 'Commander account initialized',
                'body' => sprintf(
                    'Welcome, %s. Command uplink established with %s command.',
                    $user->name,
                    self::DEFAULT_FACTION,
                ),
                'happened_at' => $baseTime->copy()->subMinutes(2),
            ],
            [
                'category' => 'fleet',
                'title' => 'Starter fleet commissioned',
                'body' => 'CSV Pioneer, ISS Valkyrie, and HSS Miner-01 are docked and reporting ready status.',
                'happened_at' => $baseTime->copy()->subMinute(),
            ],
            [
                'category' => 'exploration',
                'title' => 'First sector scan completed',
                'body' => 'Long-range sensors mapped nearby asteroid lanes. Mining and patrol routes are available for assignment.',
                'happened_at' => $baseTime,
            ],
        ];

        foreach ($entries as $entry) {
            EventLog::query()->create([
                'user_id' => $user->id,
                ...$entry,
            ]);
        }
    }
}
