<?php

namespace App\Services\Defense;

use App\Enums\DefenseLayerState;
use App\Models\PlanetBuilding;
use App\Models\PlanetDefenseLayer;
use App\Models\RoundPlanetAssignment;
use Illuminate\Support\Collection;

final class PlanetDefenseLayerSyncService
{
    public function __construct(
        private DefenseLayerCatalog $catalog,
    ) {}

    /**
     * @return Collection<int, PlanetDefenseLayer>
     */
    public function syncForAssignment(RoundPlanetAssignment $assignment): Collection
    {
        $buildings = PlanetBuilding::query()
            ->where('round_planet_assignment_id', $assignment->id)
            ->with('definition')
            ->get();

        $activeKeys = [];

        foreach ($buildings as $building) {
            $definition = $building->definition;
            if ($definition === null || ! $this->catalog->isDefenseBuilding($definition)) {
                continue;
            }

            $stats = $this->catalog->statsForBuilding($building);
            $layerKey = (string) $stats['layer_key'];
            $activeKeys[] = $layerKey;

            /** @var PlanetDefenseLayer $layer */
            $layer = PlanetDefenseLayer::query()->firstOrNew([
                'round_planet_assignment_id' => $assignment->id,
                'layer_key' => $layerKey,
            ]);

            $wasNew = ! $layer->exists;
            $maxHp = (int) $stats['max_hp'];

            if ($wasNew) {
                $layer->fill([
                    'planet_id' => $assignment->planet_id,
                    'planet_building_id' => $building->id,
                    'layer_type' => $stats['layer_type'],
                    'state' => DefenseLayerState::Active,
                    'max_hp' => $maxHp,
                    'current_hp' => $maxHp,
                    'level' => (int) $stats['level'],
                    'combat_stats' => $this->combatStatsSnapshot($stats),
                ]);
            } else {
                $layer->planet_building_id = $building->id;
                $layer->level = (int) $stats['level'];
                $layer->max_hp = max($layer->max_hp, $maxHp);
                $layer->current_hp = min($layer->current_hp, $layer->max_hp);
                $layer->combat_stats = $this->combatStatsSnapshot($stats);
                if ($layer->state === DefenseLayerState::Offline) {
                    $layer->state = DefenseLayerState::Active;
                }
            }

            $layer->save();
        }

        if ($activeKeys !== []) {
            PlanetDefenseLayer::query()
                ->where('round_planet_assignment_id', $assignment->id)
                ->whereNotIn('layer_key', $activeKeys)
                ->whereNotNull('planet_building_id')
                ->update(['state' => DefenseLayerState::Offline->value]);
        }

        return $this->activeLayers($assignment);
    }

    /**
     * @return Collection<int, PlanetDefenseLayer>
     */
    public function activeLayers(RoundPlanetAssignment $assignment): Collection
    {
        return PlanetDefenseLayer::query()
            ->where('round_planet_assignment_id', $assignment->id)
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $stats
     * @return array<string, mixed>
     */
    private function combatStatsSnapshot(array $stats): array
    {
        $level = max(1, (int) ($stats['level'] ?? 1));
        $defensePower = (int) ($stats['defense_power'] ?? 0);
        if ($defensePower === 0) {
            $defensePower = (int) ($stats['defense_power_per_level'] ?? 0) * $level;
        }

        return [
            'defense_power' => $defensePower,
            'shield_absorb_percent' => (float) ($stats['shield_absorb_percent'] ?? 0),
            'loot_block_percent' => (float) ($stats['loot_block_percent'] ?? 0),
            'defender_loss_reduction' => (float) ($stats['defender_loss_reduction'] ?? 0),
            'interception_resistance' => (float) ($stats['interception_resistance'] ?? 0),
            'recharge_seconds' => (int) ($stats['recharge_seconds'] ?? config('planet_defense.default_recharge_seconds', 7200)),
        ];
    }
}
