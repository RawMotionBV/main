<?php

namespace App\Http\View\Composers;

use App\Models\GameRound;
use App\Models\RoundPlanetAssignment;
use App\Models\User;
use App\Services\Economy\ResourceProductionService;
use App\Services\Economy\ResourceTelemetryService;
use Illuminate\View\View;

final class CommanderHudComposer
{
    public function __construct(
        private readonly ResourceProductionService $resourceProductionService,
        private readonly ResourceTelemetryService $resourceTelemetryService,
    ) {}

    public function compose(View $view): void
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return;
        }

        $playerResource = $this->resourceProductionService->syncForUser($user);
        $production = $this->resourceProductionService->telemetryForUser($user);
        $resourceTelemetry = $this->resourceTelemetryService->build($playerResource, $production);

        $primaryPlanet = null;
        $round = GameRound::active();
        if ($round) {
            $assignment = RoundPlanetAssignment::query()
                ->where('user_id', $user->id)
                ->where('game_round_id', $round->id)
                ->with('planet')
                ->first();
            $primaryPlanet = $assignment?->planet;
        }

        $view->with([
            'commanderResourceTelemetry' => $resourceTelemetry,
            'commanderPrimaryPlanet' => $primaryPlanet,
        ]);
    }
}
