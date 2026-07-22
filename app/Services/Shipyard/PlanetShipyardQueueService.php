<?php

namespace App\Services\Shipyard;

use App\Enums\SeasonEntityType;
use App\Models\GameRound;
use App\Models\RoundPlanetAssignment;
use App\Models\ShipDefinition;
use App\Models\User;
use App\Services\Queues\TimedQueueService;
use App\Services\Season\SeasonUnlockService;
use App\Models\TimedQueueItem;
use Illuminate\Validation\ValidationException;

final class PlanetShipyardQueueService
{
    public function __construct(
        private TimedQueueService $timedQueue,
        private SeasonUnlockService $seasonUnlocks,
    ) {}

    public function enqueueProduction(
        User $user,
        RoundPlanetAssignment $assignment,
        ShipDefinition $definition,
        int $quantity,
    ): TimedQueueItem {
        $this->assertAssignmentOwnership($user, $assignment);

        if (! $definition->is_active) {
            throw ValidationException::withMessages([
                'ship' => __('This hull blueprint is not available.'),
            ]);
        }

        $round = GameRound::query()->find($assignment->game_round_id);
        if ($round !== null) {
            $this->seasonUnlocks->assertCanUseEntity(
                $user,
                $round,
                SeasonEntityType::ShipDefinition,
                $definition->id,
                'ship',
            );
        }

        $quantity = max(1, min(99, $quantity));

        foreach ($definition->prerequisite_research_ids ?? [] as $reqId) {
            if (! $this->timedQueue->hasCompletedResearch($user, (int) $reqId)) {
                throw ValidationException::withMessages([
                    'prerequisites' => __('Required research is not complete.'),
                ]);
            }
        }

        $scopeMeta = $this->scopeMeta($assignment);

        return $this->timedQueue->enqueueShipyard(
            $user,
            $definition->id,
            $quantity,
            $scopeMeta,
            $assignment->game_round_id,
        );
    }

    public function cancelQueued(User $user, TimedQueueItem $item): void
    {
        if ($item->user_id !== $user->id) {
            abort(403);
        }

        $this->timedQueue->cancel($user, $item);
    }

    private function assertAssignmentOwnership(User $user, RoundPlanetAssignment $assignment): void
    {
        if ((int) $assignment->user_id !== (int) $user->id) {
            abort(403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function scopeMeta(RoundPlanetAssignment $assignment): array
    {
        return [
            'planet_scope' => 'assignment:'.$assignment->id,
            'round_planet_assignment_id' => $assignment->id,
            'planet_id' => $assignment->planet_id,
        ];
    }
}
