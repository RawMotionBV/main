<?php

namespace App\Services\Defense;

use App\Enums\DefenseLayerState;

/**
 * Player-facing defense battle summaries (separate from combat math).
 */
final class DefenseBattleReportFormatter
{
    /**
     * @param  array<string, mixed>  $defenseLayers
     * @return list<string>
     */
    public function summaryLines(array $defenseLayers): array
    {
        if ($defenseLayers === []) {
            return [];
        }

        $lines = [];
        $structures = (int) ($defenseLayers['structures_engaged'] ?? 0);
        if ($structures > 0) {
            $lines[] = __('Planetary defenses — :n structure(s) engaged', ['n' => $structures]);
        }

        $laser = (int) ($defenseLayers['laser_defense_power'] ?? 0);
        if ($laser > 0) {
            $lines[] = __('Laser batteries contributed +:pwr defense power', ['pwr' => $laser]);
        }

        $mit = is_array($defenseLayers['mitigation'] ?? null) ? $defenseLayers['mitigation'] : [];
        $absorbed = (int) ($mit['shield_absorbed'] ?? 0);
        $blocked = (int) ($mit['planet_damage_blocked'] ?? 0);
        if ($absorbed > 0 || $blocked > 0) {
            $lines[] = __('Shields absorbed :absorb · strike damage reduced by :blocked', [
                'absorb' => $absorbed,
                'blocked' => $blocked,
            ]);
        }

        $laserRetal = is_array($defenseLayers['laser_retaliation'] ?? null) ? $defenseLayers['laser_retaliation'] : [];
        if (($laserRetal['extra_attacker_loss_percent'] ?? 0) > 0) {
            $lines[] = __('Laser defense increased attacker hull losses by :pct%', [
                'pct' => number_format((float) $laserRetal['extra_attacker_loss_percent'], 1),
            ]);
        }

        if (($mit['loot_blocked'] ?? []) !== []) {
            $lines[] = __('Resource loot blocked: :loot', [
                'loot' => collect($mit['loot_blocked'])->map(fn ($v, $k) => "$k $v")->implode(', '),
            ]);
        }

        $losses = is_array($defenseLayers['structure_losses'] ?? null) ? $defenseLayers['structure_losses'] : [];
        if ($losses !== []) {
            $lines[] = __('Defense structure damage this battle: :n', ['n' => count($losses)]);
        }

        $remaining = is_array($defenseLayers['structures_after'] ?? null) ? $defenseLayers['structures_after'] : [];
        $destroyed = collect($remaining)->filter(fn (array $row) => in_array($row['state'] ?? '', [
            DefenseLayerState::Destroyed->value,
            DefenseLayerState::Depleted->value,
        ], true))->count();
        if ($destroyed > 0) {
            $lines[] = __('Structures offline or destroyed after battle: :n', ['n' => $destroyed]);
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $defenseLayers
     * @return array<string, mixed>
     */
    public function detailPanel(array $defenseLayers): array
    {
        return [
            'power_bonus' => (int) ($defenseLayers['power_bonus'] ?? 0),
            'laser_defense_power' => (int) ($defenseLayers['laser_defense_power'] ?? 0),
            'loss_reduction' => (float) ($defenseLayers['loss_reduction'] ?? 0),
            'mitigation' => $defenseLayers['mitigation'] ?? [],
            'laser_retaliation' => $defenseLayers['laser_retaliation'] ?? [],
            'structure_losses' => $defenseLayers['structure_losses'] ?? [],
            'structures_after' => $defenseLayers['structures_after'] ?? [],
            'structures_before' => $defenseLayers['structures_before'] ?? [],
        ];
    }
}
