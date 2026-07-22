<?php

namespace App\Services\Economy;

use App\Exceptions\InsufficientResourcesException;
use App\Models\BuildingDefinition;
use App\Models\GameRound;
use App\Models\PlayerResource;
use App\Models\ResearchDefinition;
use App\Models\ShipDefinition;
use App\Models\User;
use App\Support\ResourceMap;

final class ResourceCostService
{
    public function __construct(
        private readonly ResourceLedgerService $ledger,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, int>
     */
    public function normalize(array $raw): array
    {
        return ResourceMap::normalizeAmounts($raw);
    }

    /**
     * @return array<string, int>
     */
    public function forBuildingLevel(BuildingDefinition $definition, int $level): array
    {
        $levelKey = (string) $level;
        $costJson = $definition->cost_json ?? [];

        if (isset($costJson['levels'][$levelKey]) && is_array($costJson['levels'][$levelKey])) {
            return $this->normalize($costJson['levels'][$levelKey]);
        }

        if (isset($costJson[$levelKey]) && is_array($costJson[$levelKey])) {
            return $this->normalize($costJson[$levelKey]);
        }

        if (isset($costJson['base']) && is_array($costJson['base'])) {
            $multiplier = (float) ($costJson['level_multiplier'] ?? 1.5);
            $base = $this->normalize($costJson['base']);
            $scaled = [];
            foreach ($base as $resource => $amount) {
                $scaled[$resource] = (int) ceil($amount * ($multiplier ** ($level - 1)));
            }

            return $scaled;
        }

        return [];
    }

    /**
     * @return array<string, int>
     */
    public function forShip(ShipDefinition $definition): array
    {
        return $this->normalize($definition->cost_json ?? []);
    }

    /**
     * @return array<string, int>
     */
    public function forResearch(ResearchDefinition $definition): array
    {
        return $this->normalize($definition->cost_json ?? []);
    }

    /**
     * @return array<string, int>
     */
    public function forShipRepair(int $repairCostLegacyCredits): array
    {
        if ($repairCostLegacyCredits <= 0) {
            return [];
        }

        return [ResourceMap::ELECTRICITY => $repairCostLegacyCredits];
    }

    /**
     * @param  array<string, mixed>  $rawCosts
     */
    public function canAfford(User $user, array $rawCosts, ?GameRound $round = null): bool
    {
        $costs = ResourceMap::nonZeroAmounts($rawCosts);
        if ($costs === []) {
            return true;
        }

        $resource = $this->ledger->sync($user, $round);

        foreach (ResourceMap::fieldMap() as $resourceKey => $field) {
            $required = $costs[$resourceKey] ?? 0;
            if ($required > (int) $resource->{$field}) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $rawCosts
     *
     * @throws InsufficientResourcesException
     */
    public function spend(User $user, array $rawCosts, ?GameRound $round = null): PlayerResource
    {
        return $this->ledger->deduct($user, $round, $this->normalize($rawCosts));
    }

    /**
     * @param  array<string, mixed>  $rawAmounts
     */
    public function grant(User $user, array $rawAmounts, ?GameRound $round = null): PlayerResource
    {
        return $this->ledger->credit($user, $round, $this->normalize($rawAmounts));
    }
}
