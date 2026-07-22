<?php

namespace App\Services\GameTick\Processors;

use App\Services\GameTick\GameTickProcessor;
use App\Services\Tasks\GameTaskManager;

class TimedQueueTickProcessor implements GameTickProcessor
{
    public function __construct(
        private readonly GameTaskManager $gameTaskManager,
    ) {}

    public function name(): string
    {
        return 'timed_queue';
    }

    public function run(): array
    {
        $result = $this->gameTaskManager->processAllDue();

        return [
            'processed' => $result['processed'],
            'skipped' => 0,
            'errors' => $result['errors'],
        ];
    }
}
