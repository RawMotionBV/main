<?php

namespace App\Services\GameTick;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GameTickRunner
{
    /**
     * @param  iterable<GameTickProcessor>  $processors
     */
    public function __construct(
        private iterable $processors,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function run(): array
    {
        $summary = [
            'ran_at' => now()->toIso8601String(),
            'processors' => [],
            'totals' => ['processed' => 0, 'skipped' => 0, 'errors' => 0],
        ];

        foreach ($this->processors as $processor) {
            $result = $processor->run();

            $summary['processors'][$processor->name()] = $result;
            $summary['totals']['processed'] += $result['processed'];
            $summary['totals']['skipped'] += $result['skipped'];
            $summary['totals']['errors'] += $result['errors'];
        }

        Cache::put('game_tick:last_run', $summary, now()->addDays(14));

        if ($summary['totals']['processed'] > 0 || $summary['totals']['errors'] > 0) {
            Log::info('game:tick completed', $summary);
        }

        return $summary;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function lastRunSummary(): ?array
    {
        $cached = Cache::get('game_tick:last_run');

        return is_array($cached) ? $cached : null;
    }
}
