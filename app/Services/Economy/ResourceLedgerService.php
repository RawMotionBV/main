<?php

namespace App\Services\Economy;

use App\Exceptions\InsufficientResourcesException;
use App\Models\GameRound;
use App\Models\PlayerResource;
use App\Models\User;
use App\Support\ResourceMap;
use Illuminate\Support\Facades\DB;

class ResourceLedgerService
{
    public function __construct(
        private ResourceProductionService $productionService,
    ) {}

    public function sync(User $user, ?GameRound $round = null): PlayerResource
    {
        return $this->productionService->syncForUser($user, $round);
    }

    /**
     * @param  array<string, int>  $costs
     *
     * @throws InsufficientResourcesException
     */
    public function deduct(User $user, ?GameRound $round, array $costs): PlayerResource
    {
        $costs = ResourceMap::normalizeAmounts($costs);

        return DB::transaction(function () use ($user, $round, $costs): PlayerResource {
            $resource = $this->productionService->syncForUser($user, $round);

            /** @var PlayerResource $locked */
            $locked = PlayerResource::query()
                ->whereKey($resource->id)
                ->lockForUpdate()
                ->firstOrFail();

            $shortfalls = [];

            foreach (ResourceMap::fieldMap() as $resourceKey => $field) {
                $required = max(0, (int) ($costs[$resourceKey] ?? 0));

                if ($required > (int) $locked->{$field}) {
                    $shortfalls[$resourceKey] = $required - (int) $locked->{$field};
                }
            }

            if ($shortfalls !== []) {
                throw new InsufficientResourcesException($shortfalls);
            }

            foreach (ResourceMap::fieldMap() as $resourceKey => $field) {
                $required = max(0, (int) ($costs[$resourceKey] ?? 0));

                if ($required > 0) {
                    $locked->{$field} = max(0, (int) $locked->{$field} - $required);
                }
            }

            $locked->save();

            return $locked->fresh();
        });
    }

    /**
     * Credit resources, clamping each gain at the player's current storage cap.
     * Excess is discarded (overflow lost). Spending via deduct() is unrestricted by caps.
     *
     * @param  array<string, int>  $amounts
     */
    public function credit(User $user, ?GameRound $round, array $amounts): PlayerResource
    {
        $amounts = ResourceMap::normalizeAmounts($amounts);

        return DB::transaction(function () use ($user, $round, $amounts): PlayerResource {
            $resource = $this->productionService->syncForUser($user, $round);
            $caps = $this->productionService->telemetryForUser($user, $round)['caps'];

            /** @var PlayerResource $locked */
            $locked = PlayerResource::query()
                ->whereKey($resource->id)
                ->lockForUpdate()
                ->firstOrFail();

            foreach (ResourceMap::fieldMap() as $resourceKey => $field) {
                $grant = max(0, (int) ($amounts[$resourceKey] ?? 0));
                if ($grant <= 0) {
                    continue;
                }

                $current = (int) $locked->{$field};
                $cap = max(0, (int) ($caps[$resourceKey] ?? 0));
                $next = $current + $grant;

                if ($cap > 0) {
                    $next = min($cap, $next);
                }

                $locked->{$field} = $next;
            }

            $locked->save();

            return $locked->fresh();
        });
    }
}
