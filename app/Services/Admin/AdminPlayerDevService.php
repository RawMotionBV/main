<?php

namespace App\Services\Admin;

use App\Enums\MissionRunOutcome;
use App\Enums\MissionRunStatus;
use App\Enums\ShipStatus;
use App\Models\EventLog;
use App\Models\PlayerResource;
use App\Models\Sector;
use App\Models\User;
use App\Services\PlayerSetupService;
use App\Services\SectorLocationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminPlayerDevService
{
    public function __construct(
        private SectorLocationService $sectorLocationService,
    ) {}

    /**
     * @param  array{credits?: int, iron?: int, crystal?: int, gas?: int}  $amounts
     */
    public function grantResources(User $target, User $admin, array $amounts): void
    {
        DB::transaction(function () use ($target, $admin, $amounts): void {
            /** @var PlayerResource $resources */
            $resources = PlayerResource::query()
                ->where('user_id', $target->id)
                ->lockForUpdate()
                ->firstOrFail();

            foreach (['credits', 'iron', 'crystal', 'gas'] as $key) {
                $add = (int) ($amounts[$key] ?? 0);
                if ($add > 0) {
                    $resources->increment($key, $add);
                }
            }

            $this->logForPlayer(
                $target,
                $admin,
                'Admin resource grant',
                sprintf(
                    'Operator %s granted resources: %d CR, %d iron, %d crystal, %d gas.',
                    $admin->email,
                    (int) ($amounts['credits'] ?? 0),
                    (int) ($amounts['iron'] ?? 0),
                    (int) ($amounts['crystal'] ?? 0),
                    (int) ($amounts['gas'] ?? 0),
                ),
            );
        });
    }

    public function resetResources(User $target, User $admin): void
    {
        $defaults = PlayerSetupService::starterResources();

        DB::transaction(function () use ($target, $admin, $defaults): void {
            PlayerResource::query()
                ->where('user_id', $target->id)
                ->update($defaults);

            $this->logForPlayer(
                $target,
                $admin,
                'Admin resource reset',
                sprintf('Operator %s reset stockpiles to starter defaults.', $admin->email),
            );
        });
    }

    public function repairAllShips(User $target, User $admin): void
    {
        DB::transaction(function () use ($target, $admin): void {
            foreach ($target->ships as $ship) {
                $ship->update([
                    'health' => $ship->fullHealth(),
                    'status' => ShipStatus::Idle,
                ]);
            }

            $this->logForPlayer(
                $target,
                $admin,
                'Admin fleet repair',
                sprintf('Operator %s restored all ships to full readiness.', $admin->email),
            );
        });
    }

    public function clearActiveMissionRuns(User $target, User $admin): void
    {
        DB::transaction(function () use ($target, $admin): void {
            $count = $target->missionRuns()
                ->where('status', MissionRunStatus::Active)
                ->update([
                    'status' => MissionRunStatus::Failed,
                    'outcome' => MissionRunOutcome::Failure,
                ]);

            $this->logForPlayer(
                $target,
                $admin,
                'Admin mission clear',
                sprintf('Operator %s cleared %d active mission run(s).', $admin->email, $count),
            );
        });
    }

    public function moveToSector(User $target, User $admin, Sector $sector): void
    {
        if (! $sector->is_active) {
            throw ValidationException::withMessages([
                'sector' => __('Target sector is inactive.'),
            ]);
        }

        $this->sectorLocationService->assignSector($target, $sector, logTravel: true, logDiscovery: true);

        EventLog::query()->create([
            'user_id' => $target->id,
            'category' => 'admin',
            'title' => 'Admin sector relocation',
            'body' => sprintf('Operator %s moved command to %s.', $admin->email, $sector->name),
            'happened_at' => now(),
        ]);
    }

    private function logForPlayer(User $target, User $admin, string $title, string $body): void
    {
        EventLog::query()->create([
            'user_id' => $target->id,
            'category' => 'admin',
            'title' => $title,
            'body' => $body,
            'happened_at' => now(),
        ]);
    }
}
