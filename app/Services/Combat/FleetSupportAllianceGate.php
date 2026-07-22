<?php

namespace App\Services\Combat;

use App\Models\AllianceMember;

final class FleetSupportAllianceGate
{
    public function shareAlliance(int $userA, int $userB): bool
    {
        if ($userA === $userB) {
            return true;
        }

        $allianceA = AllianceMember::query()->where('user_id', $userA)->whereNull('left_at')->value('alliance_id');
        $allianceB = AllianceMember::query()->where('user_id', $userB)->whereNull('left_at')->value('alliance_id');

        return $allianceA !== null && $allianceA === $allianceB;
    }
}
