<?php

namespace App\Services;

use App\Models\EventLog;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use App\Services\Economy\ResourceLedgerService;
use App\Support\ResourceMap;
use Illuminate\Validation\ValidationException;

class DailyRewardService
{
    public function __construct(
        private DailyBriefingService $briefingService,
        private ResourceLedgerService $resourceLedgerService,
    ) {}

    public function todayUtc(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC')->startOfDay();
    }

    /**
     * @return array{
     *     can_claim: bool,
     *     cycle_day: int,
     *     streak: int,
     *     total_claims: int,
     *     reward_preview: array<string, int>,
     *     next_claim_at: \Carbon\CarbonInterface,
     *     streak_rule: string,
     *     briefing: array{key: string, title: string, body: string},
     *     cycle_days: list<array{day: int, rewards: array<string, int>, state: string}>
     * }
     */
    public function panelFor(User $user, ?PlayerProfile $profile = null): array
    {
        $profile ??= $user->playerProfile;
        $today = $this->todayUtc();
        $cycleLength = (int) config('galactic.daily_rewards.cycle_length', 7);
        $cycleDay = max(1, min($cycleLength, (int) ($profile?->daily_reward_cycle_index ?? 1)));

        $lastClaimed = $profile?->daily_reward_last_claimed_date
            ? CarbonImmutable::parse($profile->daily_reward_last_claimed_date, 'UTC')->startOfDay()
            : null;

        $canClaim = $profile !== null && ($lastClaimed === null || $lastClaimed->lt($today));

        return [
            'can_claim' => $canClaim,
            'cycle_day' => $cycleDay,
            'streak' => (int) ($profile?->daily_reward_streak ?? 0),
            'total_claims' => (int) ($profile?->daily_reward_total_claims ?? 0),
            'reward_preview' => $this->rewardsForCycleDay($cycleDay),
            'next_claim_at' => $canClaim ? $today : $today->addDay(),
            'streak_rule' => __(
                'Streak grows when you claim on consecutive UTC days. Missing a day starts a new streak at 1; your 7-day supply track pauses (it does not reset).',
            ),
            'briefing' => $this->briefingService->forUser($user, $profile),
            'cycle_days' => $this->cycleProgress($cycleDay, $lastClaimed, $today, $canClaim, $cycleLength),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function claim(User $user): void
    {
        $profile = $user->playerProfile()->firstOrFail();

        $today = $this->todayUtc();
        $lastClaimed = $profile->daily_reward_last_claimed_date
            ? CarbonImmutable::parse($profile->daily_reward_last_claimed_date, 'UTC')->startOfDay()
            : null;

        if ($lastClaimed !== null && $lastClaimed->gte($today)) {
            throw ValidationException::withMessages([
                'daily_reward' => __('Today’s stipend was already claimed. Next window opens at 00:00 UTC.'),
            ]);
        }

        $cycleLength = (int) config('galactic.daily_rewards.cycle_length', 7);
        $cycleDay = max(1, min($cycleLength, (int) $profile->daily_reward_cycle_index));
        $rewards = $this->rewardsForCycleDay($cycleDay);
        $briefing = $this->briefingService->forUser($user, $profile);

        $yesterday = $today->subDay();
        $consecutive = $lastClaimed !== null && $lastClaimed->equalTo($yesterday);

        if ($lastClaimed === null) {
            $newStreak = 1;
        } elseif ($consecutive) {
            $newStreak = $profile->daily_reward_streak + 1;
        } else {
            $newStreak = 1;
        }

        $nextCycleDay = ($lastClaimed === null || $consecutive)
            ? ($cycleDay >= $cycleLength ? 1 : $cycleDay + 1)
            : $cycleDay;

        DB::transaction(function () use ($user, $profile, $rewards, $today, $newStreak, $nextCycleDay, $cycleDay, $briefing): void {
            /** @var PlayerProfile $lockedProfile */
            $lockedProfile = PlayerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            $lastCheck = $lockedProfile->daily_reward_last_claimed_date
                ? CarbonImmutable::parse($lockedProfile->daily_reward_last_claimed_date, 'UTC')->startOfDay()
                : null;

            if ($lastCheck !== null && $lastCheck->gte($today)) {
                throw ValidationException::withMessages([
                    'daily_reward' => __('Today’s stipend was already claimed.'),
                ]);
            }

            $this->resourceLedgerService->credit($user, null, $rewards);

            $lockedProfile->update([
                'daily_reward_last_claimed_date' => $today->toDateString(),
                'daily_reward_cycle_index' => $nextCycleDay,
                'daily_reward_streak' => $newStreak,
                'daily_reward_total_claims' => $lockedProfile->daily_reward_total_claims + 1,
            ]);

            EventLog::query()->create([
                'user_id' => $user->id,
                'category' => 'retention',
                'title' => 'Daily stipend claimed',
                'body' => sprintf(
                    'Cycle day %d: %s. Streak: %d days. Briefing — %s: %s',
                    $cycleDay,
                    $this->formatRewardSummary($rewards),
                    $newStreak,
                    $briefing['title'],
                    $briefing['body'],
                ),
                'happened_at' => now(),
            ]);

            $milestones = config('galactic.daily_rewards.streak_milestone_days', [7, 14, 30]);
            if (in_array($newStreak, $milestones, true)) {
                EventLog::query()->create([
                    'user_id' => $user->id,
                    'category' => 'reward',
                    'title' => 'Attendance milestone',
                    'body' => sprintf(
                        'You have claimed daily stipends %d days in a row. Command acknowledges consistent presence.',
                        $newStreak,
                    ),
                    'happened_at' => now(),
                ]);
            }
        });
    }

    /**
     * @return array<string, int>
     */
    public function rewardsForCycleDay(int $cycleDay): array
    {
        $cycle = config('galactic.daily_rewards.cycle', []);
        $rewards = $cycle[$cycleDay] ?? $cycle[1] ?? ['electricity' => 20];

        return ResourceMap::normalizeAmounts($rewards);
    }

    /**
     * @return list<array{day: int, rewards: array<string, int>, state: string}>
     */
    private function cycleProgress(
        int $currentCycleDay,
        ?CarbonImmutable $lastClaimed,
        CarbonImmutable $today,
        bool $canClaim,
        int $cycleLength,
    ): array {
        $days = [];

        for ($day = 1; $day <= $cycleLength; $day++) {
            $state = 'upcoming';

            if ($day < $currentCycleDay) {
                $state = 'past';
            } elseif ($day === $currentCycleDay) {
                $state = $canClaim ? 'current' : ($lastClaimed?->equalTo($today) ? 'claimed_today' : 'current');
            }

            $days[] = [
                'day' => $day,
                'rewards' => $this->rewardsForCycleDay($day),
                'state' => $state,
            ];
        }

        return $days;
    }

    /**
     * @param  array<string, int>  $rewards
     */
    private function formatRewardSummary(array $rewards): string
    {
        $parts = [];

        foreach (ResourceMap::nonZeroAmounts($rewards) as $key => $amount) {
            $parts[] = '+'.number_format($amount).' '.ResourceMap::abbreviations()[$key];
        }

        return implode(', ', $parts);
    }
}
