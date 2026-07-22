<?php

namespace App\Services\GameTick\Processors;

use App\Services\GameTick\GameTickProcessor;
use App\Services\MissionRunService;

class DueMissionRunProcessor implements GameTickProcessor
{
    public function __construct(
        private MissionRunService $missionRunService,
    ) {}

    public function name(): string
    {
        return 'due_mission_runs';
    }

    public function run(): array
    {
        return $this->missionRunService->resolveAllDueRuns();
    }
}
