<?php

namespace App\Services\Queues;

use App\Models\EventLog;
use App\Models\ResearchDefinition;
use App\Models\User;
use App\Services\Economy\ResourceLedgerService;
use App\Support\ResourceMap;

class ResearchEffectService
{
    public function __construct(
        private ResourceLedgerService $ledger,
    ) {}

    /**
     * Apply research completion effects from the definition snapshot stored on the queue item.
     *
     * @param  array<string, mixed>|null  $effect
     */
    public function apply(User $user, ResearchDefinition $definition, ?array $effect = null): void
    {
        $effect ??= $definition->effect_json ?? [];

        if ($effect === []) {
            $this->logCompletion($user, $definition, __('Technology integrated into command systems.'));

            return;
        }

        $type = (string) ($effect['type'] ?? 'log');

        match ($type) {
            'resource_grant' => $this->ledger->credit($user, null, $effect['resources'] ?? []),
            default => null,
        };

        $this->logCompletion(
            $user,
            $definition,
            (string) ($effect['message'] ?? $definition->description ?? __('Technology integrated into command systems.')),
        );
    }

    private function logCompletion(User $user, ResearchDefinition $definition, string $body): void
    {
        EventLog::query()->create([
            'user_id' => $user->id,
            'category' => 'research',
            'title' => __('Research complete: :title', ['title' => $definition->title]),
            'body' => $body,
            'happened_at' => now(),
        ]);
    }
}
