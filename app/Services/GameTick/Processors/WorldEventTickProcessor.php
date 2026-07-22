<?php

namespace App\Services\GameTick\Processors;

use App\Services\GameTick\GameTickProcessor;
use App\Services\WorldEventService;

class WorldEventTickProcessor implements GameTickProcessor
{
    public function __construct(
        private WorldEventService $worldEventService,
    ) {}

    public function name(): string
    {
        return 'world_events';
    }

    public function run(): array
    {
        $expired = $this->worldEventService->expireDueInstances();
        $generated = $this->worldEventService->generateForEligiblePlayers();

        return [
            'processed' => $expired['processed'] + $generated['processed'],
            'skipped' => $expired['skipped'] + $generated['skipped'],
            'errors' => $expired['errors'] + $generated['errors'],
        ];
    }
}
