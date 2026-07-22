<?php

namespace App\Services\Economy;

use App\Models\GameRound;
use App\Models\Planet;
use App\Models\PlayerResource;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use App\Services\PlayerSetupService;
use App\Support\ResourceMap;
use Illuminate\Support\Facades\DB;

class ResourceProductionService
{
    public function __construct(
        private ResourceBalanceCatalog $catalog,
        private BuildingEffectService $buildingEffectService,
    ) {}

    public function syncForUser(User $user, ?GameRound $round = null): PlayerResource
    {
        $round ??= GameRound::active();

        return DB::transaction(function () use ($user, $round): PlayerResource {
            /** @var PlayerResource $resource */
            $resource = PlayerResource::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOr(function () use ($user, $round): PlayerResource {
                    return PlayerResource::query()->create([
                        'user_id' => $user->id,
                        'game_round_id' => $round?->id,
                        ...PlayerSetupService::starterResources(),
                        'last_synced_at' => now(),
                    ]);
                });

            $resource->game_round_id = $round?->id;

            $lastSyncedAt = $resource->last_synced_at ?? $resource->updated_at ?? now();
            $now = now();
            $elapsedSeconds = max(0, $lastSyncedAt->diffInSeconds($now));

            if ($elapsedSeconds === 0) {
                $resource->last_synced_at = $now;
                $resource->save();

                return $resource->fresh();
            }

            $telemetry = $this->telemetryForUser($user, $round);

            foreach (ResourceMap::fieldMap() as $resourceKey => $field) {
                $currentAmount = (float) $resource->{$field};
                $ratePerSecond = $telemetry['rates_per_second'][$resourceKey];
                $cap = (float) $telemetry['caps'][$resourceKey];
                $produced = $ratePerSecond * $elapsedSeconds;

                if ($cap > 0 && $currentAmount >= $cap) {
                    continue;
                }

                $resource->{$field} = (int) floor(min($cap > 0 ? $cap : PHP_FLOAT_MAX, $currentAmount + $produced));
            }

            $resource->last_synced_at = $now;
            $resource->save();

            return $resource->fresh();
        });
    }

    /**
     * @return array{
     *     rates_per_hour: array<string, float>,
     *     rates_per_second: array<string, float>,
     *     caps: array<string, int>,
     *     planet: Planet|null
     * }
     */
    public function telemetryForUser(User $user, ?GameRound $round = null): array
    {
        $round ??= GameRound::active();
        $assignment = $this->assignmentForUser($user, $round);
        $planet = $assignment?->planet;
        $baseRates = $this->catalog->baseRatesPerHour();
        $baseCaps = $this->catalog->baseCaps();
        $effects = $this->buildingEffectService->computeForAssignment($assignment);

        $ratesPerHour = [];
        $caps = [];

        foreach (ResourceMap::keys() as $resourceKey) {
            $baseRate = (float) ($baseRates[$resourceKey] ?? 0);
            $flatRate = (float) ($effects['production_flat'][$resourceKey] ?? 0);
            $percentRate = (float) ($effects['production_percent'][$resourceKey] ?? 0);
            $baseCap = (int) ($baseCaps[$resourceKey] ?? 0);
            $flatCap = (float) ($effects['storage_flat'][$resourceKey] ?? 0);

            $ratesPerHour[$resourceKey] = max(0, ($baseRate + $flatRate) * (1 + ($percentRate / 100)));
            $caps[$resourceKey] = max(0, (int) floor($baseCap + $flatCap));
        }

        return [
            'rates_per_hour' => $ratesPerHour,
            'rates_per_second' => array_map(
                fn (float $ratePerHour): float => $ratePerHour / 3600,
                $ratesPerHour
            ),
            'caps' => $caps,
            'planet' => $planet,
        ];
    }

    private function assignmentForUser(User $user, ?GameRound $round): ?RoundPlanetAssignment
    {
        if ($round === null) {
            return null;
        }

        /** @var RoundPlanetAssignment|null $assignment */
        return RoundPlanetAssignment::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->with(['planet', 'buildings.definition'])
            ->first();
    }
}
