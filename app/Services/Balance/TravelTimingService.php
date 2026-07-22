<?php

namespace App\Services\Balance;

use App\Support\GalacticSettings;

final class TravelTimingService
{
    public function __construct(
        private GameBalanceService $balance,
    ) {}

    public function baseTravelMinutes(): float
    {
        return (float) GalacticSettings::get('war.travel.base_minutes', 20);
    }

    public function returnLegSeconds(int $outboundSeconds): int
    {
        $multiplier = (float) GalacticSettings::get('war.travel.return_duration_multiplier', 0.85);

        return max(60, (int) round($outboundSeconds * max(0.1, $multiplier)));
    }

    public function fleetStrikeEngagementSeconds(): int
    {
        return max(0, (int) GalacticSettings::get('war.fleet_strike.engagement_seconds', 30));
    }
}
