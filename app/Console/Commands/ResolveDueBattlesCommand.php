<?php

namespace App\Console\Commands;

use App\Services\Combat\BattleService;
use Illuminate\Console\Command;

class ResolveDueBattlesCommand extends Command
{
    protected $signature = 'battles:resolve-due';

    protected $description = 'Advance battle lifecycle and resolve assaults past their resolves_at timestamp';

    public function handle(BattleService $battleService): int
    {
        $resolved = $battleService->resolveDueBattles();

        $this->info("Resolved {$resolved} battle(s).");

        return self::SUCCESS;
    }
}
