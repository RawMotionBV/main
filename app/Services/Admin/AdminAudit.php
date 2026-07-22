<?php

namespace App\Services\Admin;

use App\Models\AdminAuditLog;
use App\Models\User;

class AdminAudit
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function log(User $user, string $action, string $message, ?string $module = null, array $meta = []): void
    {
        AdminAuditLog::query()->create([
            'user_id' => $user->id,
            'action' => $action,
            'module' => $module,
            'message' => $message,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }
}
