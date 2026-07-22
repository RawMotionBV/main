<?php

namespace App\Services\Defense;

use App\Models\RoundPlanetAssignment;
use Illuminate\Support\Collection;

final class PlanetDefensePageService
{
    public function __construct(
        private PlanetDefenseLayerSyncService $sync,
    ) {}

    /**
     * @return array{
     *     layers: list<array<string, mixed>>,
     *     summary: array<string, int|float>
     * }
     */
    public function present(RoundPlanetAssignment $assignment): array
    {
        $layers = $this->sync->syncForAssignment($assignment);

        $rows = $layers->map(function ($layer) {
            $stats = is_array($layer->combat_stats) ? $layer->combat_stats : [];

            return [
                'id' => $layer->id,
                'key' => $layer->layer_key,
                'type' => $layer->layer_type->value,
                'type_label' => $layer->layer_type->label(),
                'state' => $layer->state->value,
                'state_label' => $layer->state->label(),
                'level' => $layer->level,
                'current_hp' => $layer->current_hp,
                'max_hp' => $layer->max_hp,
                'hp_percent' => $layer->max_hp > 0 ? (int) round(($layer->current_hp / $layer->max_hp) * 100) : 0,
                'recharges_at' => $layer->recharges_at?->format('M j, H:i'),
                'defense_power' => (int) ($stats['defense_power'] ?? 0),
                'shield_absorb_percent' => (float) ($stats['shield_absorb_percent'] ?? 0),
            ];
        })->values()->all();

        $summary = [
            'active_count' => $layers->filter(fn ($l) => $l->state->contributesToCombat())->count(),
            'total_defense_power' => collect($rows)->sum('defense_power'),
            'shield_layers' => $layers->filter(fn ($l) => $l->layer_type->absorbsFirst())->count(),
        ];

        return [
            'layers' => $rows,
            'summary' => $summary,
        ];
    }
}
