<?php

namespace App\Console\Commands;

use App\Services\GameRounds\RoundRolloverService;
use Illuminate\Console\Command;

class GameRoundLifecycleCommand extends Command
{
    protected $signature = 'game:round-lifecycle';

    protected $description = 'Mark active rounds as ending when within 3 days of end (no auto-rollover)';

    public function handle(RoundRolloverService $service): int
    {
        $phases = app(\App\Services\Alliances\GameRoundSeasonPhaseService::class);
        $phaseUpdates = $phases->syncActiveRounds();

        $ending = $service->markEndingRounds();
        $past = $service->markEndedAsEnding();

        $this->info("Synced season phase on {$phaseUpdates} round(s).");
        $this->info("Marked {$ending} round(s) as ending (within 3 days).");
        $this->info("Marked {$past} past-end round(s) as ending.");

        return self::SUCCESS;
    }
}
