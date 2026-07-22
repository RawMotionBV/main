<?php

namespace App\Support;

use App\Models\TimedQueueItem;
use Carbon\CarbonInterface;

final class QueueTimer
{
    public static function remainingSeconds(?TimedQueueItem $item): int
    {
        if ($item === null || $item->completes_at === null) {
            return 0;
        }

        return max(0, $item->completes_at->getTimestamp() - now()->getTimestamp());
    }

    public static function progressPercent(?TimedQueueItem $item): int
    {
        if ($item === null || $item->duration_seconds <= 0) {
            return 0;
        }

        if ($item->completes_at === null) {
            return 0;
        }

        $remaining = self::remainingSeconds($item);
        $elapsed = max(0, $item->duration_seconds - $remaining);

        return min(100, max(0, (int) round(($elapsed / $item->duration_seconds) * 100)));
    }

    public static function formatRemaining(int $seconds): string
    {
        if ($seconds <= 0) {
            return __('Complete');
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return __(':h h :m m', ['h' => $hours, 'm' => $minutes]);
        }

        if ($minutes > 0) {
            return __(':m min :s s', ['m' => $minutes, 's' => $secs]);
        }

        return __(':s s', ['s' => $secs]);
    }

    public static function formatDuration(int $seconds): string
    {
        return self::formatRemaining($seconds);
    }

    public static function completesLabel(?CarbonInterface $completesAt): ?string
    {
        if ($completesAt === null) {
            return null;
        }

        return __('Completes :time UTC', ['time' => $completesAt->format('M j, H:i')]);
    }
}
