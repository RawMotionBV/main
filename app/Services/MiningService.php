<?php

namespace App\Services;

use App\Exceptions\InsufficientResourcesException;
use App\Models\EventLog;
use App\Models\GameRound;
use App\Models\MiningAction;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\User;
use App\Services\Economy\ResourceLedgerService;
use App\Support\GameBalance;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MiningService
{
    public function __construct(
        private OnboardingService $onboardingService,
        private WorldEventEffectService $worldEventEffectService,
        private ResourceLedgerService $resourceLedgerService,
    ) {}
    /**
     * @return list<array{
     *     key: string,
     *     title: string,
     *     detail: string,
     *     cooldown_minutes: int,
     *     can_execute: bool,
     *     blocked_reason: string|null,
     *     available_at: \Illuminate\Support\Carbon|null
     * }>
     */
    public function actionsForUser(User $user): array
    {
        $profile = $user->playerProfile;
        $resources = $user->playerResource;
        $miningAvailableAt = $profile?->mining_available_at;
        $onCooldown = $miningAvailableAt !== null && $miningAvailableAt->isFuture();
        $sector = $profile?->currentSector;
        $focusLabel = $sector?->resource_focus->value ?? 'balanced';

        $actions = [];
        foreach ($this->miningDefinitions() as $key => $definition) {
            $blockedReason = null;
            $canExecute = true;

            if ($onCooldown) {
                $canExecute = false;
                $blockedReason = __('Mining systems recharging until :time UTC.', [
                    'time' => $miningAvailableAt->format('H:i'),
                ]);
            } elseif ($resources !== null) {
                $normalizedCosts = \App\Support\ResourceMap::normalizeAmounts($definition['costs'] ?? []);
                foreach ($normalizedCosts as $resourceKey => $amount) {
                    $field = \App\Support\ResourceMap::fieldMap()[$resourceKey];
                    if ((int) $resources->{$field} < $amount) {
                        $canExecute = false;
                        $blockedReason = __('Insufficient resources for this operation.');
                        break;
                    }
                }
            }

            $actions[] = [
                'key' => $key,
                'title' => $definition['title'],
                'detail' => $definition['detail'].($sector
                    ? ' · '.__('Sector focus: :focus', ['focus' => $focusLabel])
                    : ''),
                'cooldown_minutes' => (int) $definition['cooldown_minutes'],
                'can_execute' => $canExecute,
                'blocked_reason' => $blockedReason,
                'available_at' => $onCooldown ? $miningAvailableAt : null,
            ];
        }

        return $actions;
    }

    /**
     * @throws ValidationException
     */
    public function execute(User $user, string $actionKey): void
    {
        $definition = $this->miningDefinitions()[$actionKey] ?? null;

        if ($definition === null) {
            throw ValidationException::withMessages([
                'mining' => __('Unknown mining operation.'),
            ]);
        }

        $profile = $user->playerProfile()->firstOrFail();

        if ($profile->mining_available_at !== null && $profile->mining_available_at->isFuture()) {
            throw ValidationException::withMessages([
                'mining' => __('Mining is on cooldown until :time UTC.', [
                    'time' => $profile->mining_available_at->format('H:i'),
                ]),
            ]);
        }

        DB::transaction(function () use ($user, $profile, $definition, $actionKey): void {
            /** @var PlayerProfile $lockedProfile */
            $lockedProfile = PlayerProfile::query()
                ->with('currentSector')
                ->whereKey($profile->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProfile->mining_available_at !== null && $lockedProfile->mining_available_at->isFuture()) {
                throw ValidationException::withMessages([
                    'mining' => __('Mining is on cooldown until :time UTC.', [
                        'time' => $lockedProfile->mining_available_at->format('H:i'),
                    ]),
                ]);
            }

            try {
                $resources = $this->resourceLedgerService->deduct(
                    $user,
                    GameRound::active(),
                    $definition['costs'] ?? [],
                );
            } catch (InsufficientResourcesException) {
                throw ValidationException::withMessages([
                    'mining' => __('Insufficient resources for this operation.'),
                ]);
            }

            $baseRewards = $definition['rewards'] ?? [];
            $sector = $lockedProfile->currentSector;
            $rewards = $sector !== null
                ? GameBalance::applySectorMiningBonuses($baseRewards, $sector->resource_focus, $actionKey)
                : $baseRewards;

            $miningBonus = $this->worldEventEffectService->miningPercentBonus($user);
            if ($miningBonus !== 0) {
                foreach ($rewards as $resource => $amount) {
                    $rewards[$resource] = (int) max(0, round($amount * (1 + $miningBonus / 100)));
                }
            }

            $this->resourceLedgerService->credit($user, GameRound::active(), $rewards);

            $cooldownMinutes = (int) $definition['cooldown_minutes'];
            $lockedProfile->update([
                'mining_available_at' => now()->addMinutes($cooldownMinutes),
            ]);

            EventLog::query()->create([
                'user_id' => $user->id,
                'category' => 'mining',
                'title' => 'Mining operation complete',
                'body' => sprintf(
                    '%s finished in %s. Next mining window in %d minutes.',
                    $definition['title'],
                    $sector?->name ?? __('unknown sector'),
                    $cooldownMinutes,
                ),
                'happened_at' => now(),
            ]);
        });

        $this->onboardingService->afterMiningExecuted($user);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function miningDefinitions(): array
    {
        if (! Schema::hasTable('mining_actions')) {
            return config('galactic.mining.actions', []);
        }

        $rows = MiningAction::query()->active()->ordered()->get();

        if ($rows->isNotEmpty()) {
            $definitions = [];
            foreach ($rows as $row) {
                $definitions[$row->key] = $row->definitionArray();
            }

            return $definitions;
        }

        return config('galactic.mining.actions', []);
    }
}
