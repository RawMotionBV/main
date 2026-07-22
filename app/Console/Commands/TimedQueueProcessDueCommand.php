<?php

namespace App\Console\Commands;

use App\Services\Tasks\GameTaskManager;
use Illuminate\Console\Command;

class TimedQueueProcessDueCommand extends Command
{
    protected $signature = 'timed-queue:process-due';

    protected $description = 'Complete due gameplay queue tasks (research, building, shipyard)';

    public function handle(GameTaskManager $gameTaskManager): int
    {
        $result = $gameTaskManager->processAllDue();

        $this->info(sprintf(
            'Timed queue: processed=%d errors=%d',
            $result['processed'],
            $result['errors'],
        ));

        return $result['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
