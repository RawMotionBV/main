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
            'unlock_buildings' => null,
            default => null,
        };

        $message = match ($type) {
            'unlock_buildings' => $this->unlockBuildingsMessage($definition, $effect),
            default => (string) ($effect['message'] ?? $definition->description ?? __('Technology integrated into command systems.')),
        };

        $this->logCompletion($user, $definition, $message);
    }

    /**
     * @param  array<string, mixed>  $effect
     */
    private function unlockBuildingsMessage(ResearchDefinition $definition, array $effect): string
    {
        if (! empty($effect['message'])) {
            return (string) $effect['message'];
        }

        $keys = is_array($effect['building_keys'] ?? null) ? $effect['building_keys'] : [];
        if ($keys === []) {
            return __('New defensive structures are available in the buildings module.');
        }

        $names = \App\Models\BuildingDefinition::query()
            ->whereIn('key', $keys)
            ->pluck('name')
            ->all();

        return __('Unlocks construction: :buildings', [
            'buildings' => $names !== [] ? implode(', ', $names) : implode(', ', $keys),
        ]);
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
