<?php

namespace App\Http\Controllers;

use App\Enums\MissionRunStatus;
use App\Models\Mission;
use App\Models\GameRound;
use App\Services\DailyRewardService;
use App\Services\Economy\ResourceProductionService;
use App\Services\Economy\ResourceTelemetryService;
use App\Services\MiningService;
use App\Services\OnboardingService;
use App\Services\SectorLocationService;
use App\Services\WhatsNewService;
use App\Services\Buildings\BuildingQueuePresenterService;
use App\Services\Research\ResearchQueuePresenterService;
use App\Services\Fleet\FleetPageService;
use App\Services\Shipyard\ShipyardQueuePresenterService;
use App\Services\Tasks\GameTaskManager;
use App\Services\WorldEventService;
use App\Services\War\SoloPlanetAssignmentService;
use App\Support\GameBalance;
use App\Support\GalacticSettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        MiningService $miningService,
        SectorLocationService $sectorLocationService,
        OnboardingService $onboardingService,
        DailyRewardService $dailyRewardService,
        WorldEventService $worldEventService,
        WhatsNewService $whatsNewService,
        ResourceProductionService $resourceProductionService,
        ResourceTelemetryService $resourceTelemetryService,
        SoloPlanetAssignmentService $soloPlanets,
        GameTaskManager $gameTaskManager,
        ResearchQueuePresenterService $researchQueuePresenter,
        BuildingQueuePresenterService $buildingQueuePresenter,
        ShipyardQueuePresenterService $shipyardQueuePresenter,
        FleetPageService $fleetPageService,
    ): View
    {
        $user = $request->user();
        $sectorLocationService->ensureLocated($user);
        $gameTaskManager->syncForUser($user);
        if ($activeRound = GameRound::active()) {
            $soloPlanets->ensureAssigned($user, $activeRound);
        }
        $playerResource = $resourceProductionService->syncForUser($user);
        $resourceProduction = $resourceProductionService->telemetryForUser($user);
        $resourceTelemetry = $resourceTelemetryService->build($playerResource, $resourceProduction);
        $user->setRelation('playerResource', $playerResource);

        $profile = $user->playerProfile()->with(['currentSector.controllingFaction'])->first();
        $maxActive = (int) GalacticSettings::get('missions.max_active_runs', 1);

        $activeMissionRuns = $user->missionRuns()
            ->with('mission')
            ->where('status', MissionRunStatus::Active)
            ->orderBy('ends_at')
            ->get();

        $activeMissionCount = $activeMissionRuns->count();

        $canStartMission = $activeMissionCount < $maxActive;
        $missionBlockReason = null;

        if ($profile?->mission_available_at !== null && $profile->mission_available_at->isFuture()) {
            $canStartMission = false;
            $missionBlockReason = __('Mission channel reopens at :time UTC.', [
                'time' => $profile->mission_available_at->format('H:i'),
            ]);
        } elseif (! $canStartMission) {
            $missionBlockReason = __('Resolve your active mission before starting another.');
        }

        $progression = $profile
            ? GameBalance::experienceProgress($profile->experience)
            : null;

        return view('dashboard', [
            'ships' => $user->ships()->orderBy('name')->get(),
            'playerResource' => $playerResource,
            'resourceTelemetry' => $resourceTelemetry,
            'playerProfile' => $profile,
            'progression' => $progression,
            'miningActions' => $miningService->actionsForUser($user),
            'miningCooldownUntil' => $profile?->mining_available_at,
            'currentSector' => $profile?->currentSector,
            'travelCooldownUntil' => $profile?->travel_available_at,
            'recentEvents' => $user->eventLogs()
                ->orderByDesc('happened_at')
                ->limit(10)
                ->get(),
            'missions' => Mission::query()->orderByDesc('is_active')->orderBy('title')->get(),
            'activeMissionRuns' => $activeMissionRuns,
            'activeMissionCount' => $activeMissionCount,
            'maxActiveMissions' => $maxActive,
            'resolvedMissionRuns' => $user->missionRuns()
                ->with('mission')
                ->whereIn('status', [MissionRunStatus::Completed, MissionRunStatus::Failed])
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get(),
            'canStartMission' => $canStartMission,
            'missionBlockReason' => $missionBlockReason,
            'onboarding' => $onboardingService->panelFor($profile),
            'dailyReward' => $dailyRewardService->panelFor($user, $profile),
            'worldBriefing' => $worldEventService->briefingFor($user),
            'whatsNewHighlight' => $whatsNewService->getPendingHighlightForUser($user),
            'activeTimers' => collect($gameTaskManager->activeTimersForUser($user, 2)),
            'researchQueueSummary' => $researchQueuePresenter->dashboardSummary($user),
            'buildingQueueSummary' => $buildingQueuePresenter->dashboardSummary($user),
            'shipyardQueueSummary' => $shipyardQueuePresenter->dashboardSummary($user),
            'fleetSummary' => $fleetPageService->dashboardSummary($user),
        ]);
    }
}
