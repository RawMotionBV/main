<?php

namespace App\Services\Shipyard;

use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\GameRound;
use App\Models\Planet;
use App\Models\RoundPlanetAssignment;
use App\Models\ShipDefinition;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\Queues\TimedQueueService;
use App\Services\Season\SeasonUnlockService;
use App\Support\GalacticSettings;
use App\Support\QueueTimer;
use App\Support\ResourceMap;

final class ShipyardPageService
{
    public function __construct(
        private TimedQueueService $timedQueue,
        private SeasonUnlockService $seasonUnlocks,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function hullOptionsFor(User $user, RoundPlanetAssignment $assignment): array
    {
        $round = GameRound::query()->find($assignment->game_round_id);
        $scopeMeta = ['planet_scope' => 'assignment:'.$assignment->id];
        $queueItems = $this->timedQueue->shipyardQueueForPlanet($user, $scopeMeta);

        $definitions = ShipDefinition::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $speedMultiplier = max(0.1, (float) GalacticSettings::get('balance.build_speed_multiplier', 1));

        $out = [];
        foreach ($definitions as $definition) {
            $blocked = null;
            $availability = 'available';

            if ($round !== null && ! $this->seasonUnlocks->canUseEntity(
                $user,
                $round,
                \App\Enums\SeasonEntityType::ShipDefinition,
                $definition->id,
            )) {
                $availability = 'locked';
                $blocked = __('Locked for this season');
                $canEnqueue = false;
            } else {
                $canEnqueue = true;
                foreach ($definition->prerequisite_research_ids ?? [] as $reqId) {
                    if (! $this->timedQueue->hasCompletedResearch($user, (int) $reqId)) {
                        $canEnqueue = false;
                        $availability = 'locked';
                        $blocked = __('Complete required research first');
                        break;
                    }
                }
            }

            $activeForHull = $queueItems->first(fn (TimedQueueItem $item): bool => $item->status === TimedQueueStatus::Active
                && (int) $item->subject_key === $definition->id);

            if ($activeForHull !== null) {
                $availability = 'active';
            } elseif ($queueItems->contains(fn (TimedQueueItem $item): bool => $item->status === TimedQueueStatus::Queued
                && (int) $item->subject_key === $definition->id)) {
                $availability = 'queued';
            }

            $unitCosts = $definition->normalizedCosts();
            $buildSeconds = max(1, (int) round($definition->build_seconds / $speedMultiplier));

            $out[] = [
                'id' => $definition->id,
                'key' => $definition->key,
                'name' => $definition->name,
                'ship_class' => $definition->ship_class,
                'costs' => $unitCosts,
                'cost_label' => $this->formatCosts($unitCosts),
                'build_seconds' => $definition->build_seconds,
                'build_label' => QueueTimer::formatDuration($buildSeconds),
                'scaled_build_seconds' => $buildSeconds,
                'stats' => [
                    'health' => (int) $definition->max_health,
                    'attack' => (int) $definition->attack,
                    'defense' => (int) $definition->defense,
                    'speed' => (int) $definition->speed,
                ],
                'can_enqueue' => $canEnqueue,
                'availability' => $availability,
                'blocked_reason' => $blocked,
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, int>  $costs
     */
    private function formatCosts(array $costs): string
    {
        $parts = [];
        foreach (ResourceMap::nonZeroAmounts($costs) as $key => $amount) {
            $parts[] = ResourceMap::abbreviations()[$key].': '.$amount;
        }

        return $parts === [] ? '—' : implode(' · ', $parts);
    }
}
