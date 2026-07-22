<?php

namespace App\Services\Alliances;

use App\Models\Alliance;
use App\Models\AllianceAuditLog;
use App\Models\GameRound;
use App\Models\User;

final class AllianceAudit
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function log(
        ?Alliance $alliance,
        ?GameRound $round,
        ?User $actor,
        string $action,
        string $message,
        array $meta = [],
    ): void {
        AllianceAuditLog::query()->create([
            'alliance_id' => $alliance?->id,
            'game_round_id' => $round?->id ?? $alliance?->game_round_id,
            'user_id' => $actor?->id,
            'action' => $action,
            'message' => $message,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }
}
