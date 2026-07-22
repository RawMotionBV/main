<?php

namespace App\Console\Commands;

use App\Services\GameTick\GameTickRunner;
use Illuminate\Console\Command;

class GameTickCommand extends Command
{
    protected $signature = 'game:tick';

    protected $description = 'Process due timed game mechanics (missions, etc.)';

    public function handle(GameTickRunner $runner): int
    {
        if (! config('galactic.game_tick.enabled', true)) {
            $this->warn('Game tick is disabled in config (galactic.game_tick.enabled).');

            return self::SUCCESS;
        }

        $summary = $runner->run();

        foreach ($summary['processors'] as $name => $result) {
            $this->line(sprintf(
                '%s: processed=%d skipped=%d errors=%d',
                $name,
                $result['processed'],
                $result['skipped'],
                $result['errors'],
            ));
        }

        $totals = $summary['totals'];
        $this->info(sprintf(
            'Tick complete at %s — processed=%d skipped=%d errors=%d',
            $summary['ran_at'],
            $totals['processed'],
            $totals['skipped'],
            $totals['errors'],
        ));

        return $totals['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
