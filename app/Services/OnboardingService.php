<?php

namespace App\Services;

use App\Enums\OnboardingStep;
use App\Models\EventLog;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OnboardingService
{
    public function isActive(?PlayerProfile $profile): bool
    {
        return $profile !== null && $profile->onboarding_completed_at === null;
    }

    public function currentStep(?PlayerProfile $profile): ?OnboardingStep
    {
        if (! $this->isActive($profile)) {
            return null;
        }

        return OnboardingStep::tryFrom((int) $profile->onboarding_step)
            ?? OnboardingStep::Resources;
    }

    /**
     * @return array{
     *     active: bool,
     *     step: OnboardingStep|null,
     *     position: int,
     *     total: int,
     *     title: string,
     *     body: string,
     *     hint: string|null,
     *     target_id: string|null,
     *     mode: string,
     *     step_key: string|null
     * }
     */
    public function panelFor(?PlayerProfile $profile): array
    {
        $step = $this->currentStep($profile);
        $total = count(OnboardingStep::ordered());

        if ($step === null) {
            return [
                'active' => false,
                'step' => null,
                'position' => $total,
                'total' => $total,
                'title' => '',
                'body' => '',
                'hint' => null,
                'target_id' => null,
                'mode' => 'none',
                'step_key' => null,
            ];
        }

        $copy = $this->copyFor($step, $profile);

        return [
            'active' => true,
            'step' => $step,
            'position' => $step->position(),
            'total' => $total,
            'title' => $copy['title'],
            'body' => $copy['body'],
            'hint' => $copy['hint'],
            'target_id' => $copy['target_id'],
            'mode' => $copy['mode'],
            'step_key' => $step->key(),
        ];
    }

    public function initializeForNewCommander(User $user): void
    {
        $profile = $user->playerProfile;

        if ($profile === null) {
            return;
        }

        $profile->update([
            'onboarding_step' => OnboardingStep::Resources->value,
            'onboarding_completed_at' => null,
            'onboarding_reward_granted' => false,
        ]);

        EventLog::query()->create([
            'user_id' => $user->id,
            'category' => 'system',
            'title' => 'Training brief opened',
            'body' => 'Command uplink will walk you through resources, mining, fleet, missions, and sector context.',
            'happened_at' => now(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function acknowledge(User $user, string $stepKey): void
    {
        $step = OnboardingStep::fromKey($stepKey);

        if ($step === null) {
            throw ValidationException::withMessages([
                'onboarding' => __('Unknown training step.'),
            ]);
        }

        $profile = $user->playerProfile()->firstOrFail();

        if (! $this->isActive($profile)) {
            return;
        }

        if ($this->currentStep($profile) !== $step) {
            throw ValidationException::withMessages([
                'onboarding' => __('This training step is no longer active.'),
            ]);
        }

        if (! in_array($step, [OnboardingStep::Resources, OnboardingStep::Fleet, OnboardingStep::Events, OnboardingStep::Sector], true)) {
            throw ValidationException::withMessages([
                'onboarding' => __('Complete the highlighted action to continue.'),
            ]);
        }

        $this->advanceOrComplete($user, $profile, $step);
    }

    public function skip(User $user): void
    {
        $profile = $user->playerProfile()->firstOrFail();

        if (! $this->isActive($profile)) {
            return;
        }

        $profile->update([
            'onboarding_completed_at' => now(),
        ]);

        EventLog::query()->create([
            'user_id' => $user->id,
            'category' => 'system',
            'title' => 'Training brief dismissed',
            'body' => 'You skipped the guided onboarding. Reopen the training brief from Command whenever you need a refresher.',
            'happened_at' => now(),
        ]);
    }

    public function afterMiningExecuted(User $user): void
    {
        $this->afterGameplayAction($user, OnboardingStep::Mining);
    }

    public function afterMissionStarted(User $user): void
    {
        $this->afterGameplayAction($user, OnboardingStep::Mission);
    }

    private function afterGameplayAction(User $user, OnboardingStep $expectedStep): void
    {
        $profile = $user->playerProfile;

        if ($profile === null || ! $this->isActive($profile)) {
            return;
        }

        if ($this->currentStep($profile) !== $expectedStep) {
            return;
        }

        $this->advanceOrComplete($user, $profile, $expectedStep);
    }

    private function advanceOrComplete(User $user, PlayerProfile $profile, OnboardingStep $completedStep): void
    {
        $next = $completedStep->next();

        if ($next === null) {
            $this->finish($user, $profile);

            return;
        }

        $profile->update([
            'onboarding_step' => $next->value,
        ]);
    }

    private function finish(User $user, PlayerProfile $profile): void
    {
        DB::transaction(function () use ($user, $profile): void {
            /** @var PlayerProfile $locked */
            $locked = PlayerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            if ($locked->onboarding_completed_at !== null) {
                return;
            }

            $locked->update([
                'onboarding_completed_at' => now(),
            ]);

            if (! $locked->onboarding_reward_granted) {
                $reward = config('galactic.onboarding.completion_reward', [
                    'credits' => 75,
                    'iron' => 30,
                ]);

                /** @var PlayerResource|null $resources */
                $resources = PlayerResource::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($resources !== null) {
                    foreach ($reward as $field => $amount) {
                        if ($amount > 0 && in_array($field, ['credits', 'iron', 'crystal', 'gas'], true)) {
                            $resources->increment($field, (int) $amount);
                        }
                    }
                }

                $locked->update(['onboarding_reward_granted' => true]);

                EventLog::query()->create([
                    'user_id' => $user->id,
                    'category' => 'system',
                    'title' => 'Training brief complete',
                    'body' => sprintf(
                        'Commendation logged. Bonus stockpile: +%d CR, +%d iron.',
                        (int) ($reward['credits'] ?? 0),
                        (int) ($reward['iron'] ?? 0),
                    ),
                    'happened_at' => now(),
                ]);
            }
        });
    }

    /**
     * @return array{title: string, body: string, hint: string|null, target_id: string|null, mode: string}
     */
    private function copyFor(OnboardingStep $step, ?PlayerProfile $profile): array
    {
        $miningBlocked = $profile?->mining_available_at !== null && $profile->mining_available_at->isFuture();
        $missionBlocked = $profile?->mission_available_at !== null && $profile->mission_available_at->isFuture();

        return match ($step) {
            OnboardingStep::Resources => [
                'title' => __('Read your resource ledger'),
                'body' => __('Credits pay for ops. Iron, crystal, and gas fuel mining and missions. Check the four counters below — they update after every action.'),
                'hint' => null,
                'target_id' => 'onboarding-resources',
                'mode' => 'acknowledge',
            ],
            OnboardingStep::Mining => [
                'title' => __('Run your first extraction'),
                'body' => __('Use “Deploy mining drones” — no cost, fast cooldown. Tap Execute extraction on the card below.'),
                'hint' => $miningBlocked
                    ? __('Mining is recharging. Review your fleet while you wait, then continue when ready.')
                    : __('If an action is blocked, read the amber note on that card — cooldowns and costs are normal.'),
                'target_id' => 'onboarding-mining',
                'mode' => 'action',
            ],
            OnboardingStep::Fleet => [
                'title' => __('Inspect your fleet'),
                'body' => __('Scroll to Fleet status. Each hull shows health, combat stats, and repair cost. You will need idle ships for missions and combat.'),
                'hint' => null,
                'target_id' => 'fleet',
                'mode' => 'acknowledge',
            ],
            OnboardingStep::Mission => [
                'title' => __('Accept your first contract'),
                'body' => __('Under Open contracts, pick a low-risk mission and tap Accept contract. Only one mission runs at a time.'),
                'hint' => $missionBlocked
                    ? __('Mission channel is cooling down — finish or wait, then try again.')
                    : __('Missions take real time. You will resolve them when the timer ends.'),
                'target_id' => 'missions',
                'mode' => 'action',
            ],
            OnboardingStep::Events => [
                'title' => __('Watch the signal log'),
                'body' => __('Every operation posts here. After you start a mission, you should see a “Mission started” entry at the bottom of Command.'),
                'hint' => null,
                'target_id' => 'onboarding-log',
                'mode' => 'acknowledge',
            ],
            OnboardingStep::Sector => [
                'title' => __('Know your sector'),
                'body' => __('The Command HUD shows your sector and resource focus — it boosts certain mining. Use Map in the bottom nav later to relocate.'),
                'hint' => __('Diplomacy and combat also depend on where you are. No jump required for this step.'),
                'target_id' => 'onboarding-hud',
                'mode' => 'acknowledge',
            ],
        };
    }
}
