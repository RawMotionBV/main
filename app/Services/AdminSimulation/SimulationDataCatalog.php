<?php

namespace App\Services\AdminSimulation;

use App\Models\Mission;
use App\Models\MiningAction;
use App\Support\GalacticSettings;
use App\Support\GameBalance;
use Illuminate\Support\Facades\Schema;

final class SimulationDataCatalog
{
    /**
     * @return list<array{id: int, title: string, duration_minutes: int, risk: string}>
     */
    public static function missions(): array
    {
        return Mission::query()
            ->where('is_active', true)
            ->orderBy('title')
            ->get(['id', 'title', 'duration_minutes', 'risk_level'])
            ->map(fn (Mission $m) => [
                'id' => $m->id,
                'title' => $m->title,
                'duration_minutes' => $m->duration_minutes,
                'risk' => $m->risk_level->value,
            ])
            ->all();
    }

    /**
     * @return array<string, array{cooldown_minutes: int, rewards: array<string, int>, costs: array<string, int>, title: string}>
     */
    public static function mines(): array
    {
        if (Schema::hasTable('mining_actions')) {
            $rows = MiningAction::query()->active()->ordered()->get();
            if ($rows->isNotEmpty()) {
                $out = [];
                foreach ($rows as $row) {
                    $out[$row->key] = [
                        'title' => $row->title,
                        'cooldown_minutes' => (int) $row->cooldown_minutes,
                        'rewards' => $row->rewards ?? [],
                        'costs' => $row->costs ?? [],
                    ];
                }

                return $out;
            }
        }

        $fromConfig = config('galactic.mining.actions', []);
        $normalized = [];
        foreach ($fromConfig as $key => $def) {
            $normalized[$key] = [
                'title' => $def['title'] ?? $key,
                'cooldown_minutes' => (int) ($def['cooldown_minutes'] ?? 5),
                'rewards' => $def['rewards'] ?? [],
                'costs' => $def['costs'] ?? [],
            ];
        }

        return $normalized;
    }

    public static function defaultMineKey(): string
    {
        $mines = self::mines();

        return array_key_first($mines) ?? 'iron_drone';
    }

    public static function missionCooldownMinutes(): int
    {
        return (int) GalacticSettings::get('missions.post_resolve_cooldown_minutes', 3);
    }

    public static function roundWeeks(): int
    {
        return (int) GalacticSettings::get('rounds.default_duration_weeks', 4);
    }
}
