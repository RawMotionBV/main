<?php

namespace App\Services\Defense;

use App\Enums\DefenseLayerType;
use App\Models\BuildingDefinition;
use App\Models\PlanetBuilding;

/**
 * Single source of truth for defense building metadata, research gates, and combat stats.
 */
final class DefenseBuildingCatalog
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function allByKey(): array
    {
        $out = [];
        foreach ($this->rawBuildings() as $row) {
            if (! is_array($row) || empty($row['key'])) {
                continue;
            }
            $out[(string) $row['key']] = $row;
        }

        return $out;
    }

    public function has(string $key): bool
    {
        return isset($this->allByKey()[$key]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(string $key): ?array
    {
        return $this->allByKey()[$key] ?? null;
    }

    public function isDefenseBuilding(BuildingDefinition $definition): bool
    {
        if ($this->has($definition->key)) {
            return true;
        }

        $effects = is_array($definition->effects_json) ? $definition->effects_json : [];

        return isset($effects['defense_layer']);
    }

    public function isDefenseKey(string $key): bool
    {
        return $this->has($key);
    }

    /**
     * @return list<string>
     */
    public function requiredResearchKeys(string $buildingKey, int $targetLevel = 1): array
    {
        $entry = $this->get($buildingKey);
        if ($entry === null) {
            return [];
        }

        $keys = [];
        $research = is_array($entry['research'] ?? null) ? $entry['research'] : [];
        foreach ($research['construct'] ?? [] as $key) {
            if (is_string($key) && $key !== '') {
                $keys[] = $key;
            }
        }

        $byLevel = is_array($research['by_level'] ?? null) ? $research['by_level'] : [];
        foreach ($byLevel as $level => $levelKeys) {
            if ((int) $level === $targetLevel && is_array($levelKeys)) {
                foreach ($levelKeys as $key) {
                    if (is_string($key) && $key !== '') {
                        $keys[] = $key;
                    }
                }
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @return array<string, mixed>
     */
    public function uiMeta(BuildingDefinition $definition): array
    {
        $entry = $this->get($definition->key);
        if ($entry === null) {
            return [
                'is_defense_dataset' => false,
                'type' => null,
                'type_label' => null,
                'tier' => null,
                'tier_label' => null,
                'upgrade_next' => null,
                'upgrade_previous' => null,
            ];
        }

        $type = (string) ($entry['type'] ?? 'shield');
        $tier = (string) ($entry['tier'] ?? 'basic');
        $path = is_array($entry['upgrade_path'] ?? null) ? $entry['upgrade_path'] : [];

        return [
            'is_defense_dataset' => true,
            'type' => $type,
            'type_label' => $this->typeLabel($type),
            'tier' => $tier,
            'tier_label' => $this->tierLabel($tier),
            'upgrade_next' => $path['next'] ?? null,
            'upgrade_previous' => $path['previous'] ?? null,
        ];
    }

    /**
     * Combat-ready stats for a constructed building (authoritative for defense layers).
     *
     * @return array<string, mixed>
     */
    public function combatStatsForPlanetBuilding(PlanetBuilding $building): array
    {
        $definition = $building->definition;
        $key = $definition?->key ?? 'unknown';

        return $this->combatStatsAtLevel($key, max(1, (int) $building->level), $definition?->name);
    }

    /**
     * @return array<string, mixed>
     */
    public function combatStatsAtLevel(string $buildingKey, int $level, ?string $displayName = null): array
    {
        $level = max(1, $level);
        $entry = $this->get($buildingKey);
        $combat = is_array($entry['combat'] ?? null) ? $entry['combat'] : [];
        $fallback = config('planet_defense.fallback_layers.'.$buildingKey, []);

        if ($combat === [] && $definition = BuildingDefinition::query()->where('key', $buildingKey)->first()) {
            $effects = is_array($definition->effects_json) ? $definition->effects_json : [];
            $combat = is_array($effects['defense_layer'] ?? null) ? $effects['defense_layer'] : [];
            $displayName ??= $definition->name;
        }

        $typeRaw = (string) ($combat['layer_type'] ?? $fallback['type'] ?? 'turret');
        $type = DefenseLayerType::tryFrom($typeRaw) ?? DefenseLayerType::Turret;

        $baseHpPerLevel = (int) ($combat['base_hp_per_level'] ?? $fallback['base_hp_per_level'] ?? 200);
        $defensePerLevel = (int) ($combat['defense_power_per_level'] ?? $fallback['defense_power_per_level'] ?? 0);
        $maxHp = max(50, $baseHpPerLevel * $level);
        $defensePower = $defensePerLevel * $level;

        $retaliationWeight = (float) ($combat['laser_retaliation_weight'] ?? 1.0);
        if ($type === DefenseLayerType::Turret || $type === DefenseLayerType::Station) {
            $defensePower = (int) round($defensePower * $retaliationWeight);
        }

        return [
            'layer_key' => $buildingKey,
            'layer_type' => $type,
            'label' => $displayName ?? (string) ($entry['name'] ?? $fallback['label'] ?? $buildingKey),
            'level' => $level,
            'max_hp' => $maxHp,
            'defense_power' => $defensePower,
            'defense_power_per_level' => $defensePerLevel,
            'shield_absorb_percent' => (float) ($combat['shield_absorb_percent'] ?? $fallback['shield_absorb_percent'] ?? 0),
            'loot_block_percent' => (float) ($combat['loot_block_percent'] ?? $fallback['loot_block_percent'] ?? 0),
            'defender_loss_reduction' => (float) ($combat['defender_loss_reduction'] ?? $fallback['defender_loss_reduction'] ?? 0),
            'interception_resistance' => (float) ($combat['interception_resistance'] ?? $fallback['interception_resistance'] ?? 0),
            'recharge_seconds' => (int) ($combat['recharge_seconds'] ?? $fallback['recharge_seconds'] ?? config('planet_defense.default_recharge_seconds', 7200)),
        ];
    }

    /**
     * Persist dataset rows into building_definitions (season seed / balance deploy).
     */
    public function syncToDatabase(): void
    {
        $defaults = config('defense_buildings.defaults', []);
        $maxLevel = (int) ($defaults['max_level'] ?? 5);
        $defaultCost = is_array($defaults['cost'] ?? null) ? $defaults['cost'] : [];
        $defaultSeconds = is_array($defaults['build_seconds'] ?? null) ? $defaults['build_seconds'] : [];

        foreach ($this->rawBuildings() as $row) {
            if (! is_array($row) || empty($row['key'])) {
                continue;
            }

            $research = is_array($row['research'] ?? null) ? $row['research'] : [];
            $prerequisites = [
                'research' => array_values(array_filter($research['construct'] ?? [], fn ($k) => is_string($k) && $k !== '')),
            ];
            if (! empty($research['by_level']) && is_array($research['by_level'])) {
                $prerequisites['research_by_level'] = $research['by_level'];
            }

            $combat = is_array($row['combat'] ?? null) ? $row['combat'] : [];
            $effects = ['defense_layer' => $this->combatToEffectsLayer($combat)];

            BuildingDefinition::query()->updateOrCreate(
                ['key' => (string) $row['key']],
                [
                    'name' => (string) ($row['name'] ?? $row['key']),
                    'description' => (string) ($row['description'] ?? ''),
                    'max_level' => (int) ($row['max_level'] ?? $maxLevel),
                    'cost_json' => is_array($row['cost'] ?? null) ? $row['cost'] : $defaultCost,
                    'build_seconds' => is_array($row['build_seconds'] ?? null) ? $row['build_seconds'] : $defaultSeconds,
                    'prerequisites' => $prerequisites,
                    'effects_json' => array_merge(
                        $effects,
                        ['defense_meta' => [
                            'type' => $row['type'] ?? null,
                            'tier' => $row['tier'] ?? null,
                            'upgrade_path' => $row['upgrade_path'] ?? null,
                        ]],
                    ),
                    'is_active' => true,
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                ],
            );
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function fallbackLayersForConfig(): array
    {
        $layers = [];
        foreach ($this->allByKey() as $key => $entry) {
            $combat = is_array($entry['combat'] ?? null) ? $entry['combat'] : [];
            if ($combat === []) {
                continue;
            }
            $layers[$key] = array_merge(
                ['label' => (string) ($entry['name'] ?? $key)],
                $this->combatToEffectsLayer($combat),
            );
        }

        return $layers;
    }

    public function typeLabel(string $typeKey): string
    {
        $types = config('defense_buildings.types', []);
        $type = is_array($types[$typeKey] ?? null) ? $types[$typeKey] : null;

        return __((string) ($type['label'] ?? ucfirst(str_replace('_', ' ', $typeKey))));
    }

    public function tierLabel(string $tierKey): string
    {
        $tiers = config('defense_buildings.tiers', []);
        $label = is_string($tiers[$tierKey] ?? null) ? $tiers[$tierKey] : ucfirst($tierKey);

        return __($label);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rawBuildings(): array
    {
        $buildings = config('defense_buildings.buildings', []);

        return is_array($buildings) ? $buildings : [];
    }

    /**
     * @param  array<string, mixed>  $combat
     * @return array<string, mixed>
     */
    private function combatToEffectsLayer(array $combat): array
    {
        $layer = [
            'type' => (string) ($combat['layer_type'] ?? 'turret'),
            'base_hp_per_level' => (int) ($combat['base_hp_per_level'] ?? 200),
            'defense_power_per_level' => (int) ($combat['defense_power_per_level'] ?? 0),
            'shield_absorb_percent' => (float) ($combat['shield_absorb_percent'] ?? 0),
            'loot_block_percent' => (float) ($combat['loot_block_percent'] ?? 0),
            'defender_loss_reduction' => (float) ($combat['defender_loss_reduction'] ?? 0),
            'interception_resistance' => (float) ($combat['interception_resistance'] ?? 0),
        ];

        if (isset($combat['recharge_seconds']) && $combat['recharge_seconds'] !== null) {
            $layer['recharge_seconds'] = (int) $combat['recharge_seconds'];
        }
        if (isset($combat['laser_retaliation_weight'])) {
            $layer['laser_retaliation_weight'] = (float) $combat['laser_retaliation_weight'];
        }

        return $layer;
    }
}
