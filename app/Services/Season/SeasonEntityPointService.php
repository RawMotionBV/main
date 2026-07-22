<?php

namespace App\Services\Season;

use App\Enums\SeasonEntityType;
use App\Models\SeasonEntityPointValue;
use Illuminate\Support\Facades\Cache;

final class SeasonEntityPointService
{
    /**
     * @return array<string, SeasonEntityPointValue>
     */
    private function activeMap(): array
    {
        return Cache::remember('season_entity_points.active', 60, function (): array {
            $map = [];
            foreach (SeasonEntityPointValue::query()->where('is_active', true)->get() as $row) {
                $key = $this->cacheKey($row->entity_type, $row->entity_id, $row->entity_key);
                $map[$key] = $row;
            }

            return $map;
        });
    }

    public function forgetCache(): void
    {
        Cache::forget('season_entity_points.active');
    }

    public function pointsFor(
        SeasonEntityType $type,
        ?int $entityId = null,
        ?string $entityKey = null,
        int $level = 1,
    ): int {
        $row = $this->activeMap()[$this->cacheKey($type, $entityId, $entityKey)] ?? null;

        if ($row === null) {
            return $this->fallbackPoints($type, $entityId, $entityKey, $level);
        }

        $base = (int) $row->points;
        $perLevel = $row->points_per_level;

        if ($perLevel !== null && $level > 1) {
            return $base + ($perLevel * max(0, $level - 1));
        }

        return $base * max(1, $level);
    }

    private function cacheKey(SeasonEntityType $type, ?int $entityId, ?string $entityKey): string
    {
        return $type->value.':'.($entityId ?? 'null').':'.($entityKey ?? 'null');
    }

    private function fallbackPoints(SeasonEntityType $type, ?int $entityId, ?string $entityKey, int $level): int
    {
        return match ($type) {
            SeasonEntityType::Resource => match ($entityKey) {
                'credits' => (int) floor(min(500, $level) / 100),
                default => 0,
            },
            SeasonEntityType::ShipInstance => 25,
            SeasonEntityType::ResearchDefinition => 10 * max(1, $level),
            default => 0,
        };
    }
}
