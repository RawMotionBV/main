<?php

namespace App\Services\AdminRetention;

use App\Models\EventLog;
use App\Models\GameRound;
use App\Models\MissionRun;
use App\Models\PlayerProfile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Retention and cohort analytics from gameplay activity logs.
 */
final class RetentionDashboardService
{
    /** @var list<int> */
    private const RETENTION_DAYS = [1, 3, 7, 14, 30];

    /**
     * @return array<string, mixed>
     */
    public function build(Request $request): array
    {
        [$start, $end] = $this->cohortDateWindow($request);
        $segment = $request->string('segment')->toString() ?: 'all';
        $activeRound = GameRound::active();
        $cohortRows = $this->buildCohorts($start, $end, $segment, $activeRound);

        return [
            'filters' => [
                'from' => $start->format('Y-m-d'),
                'to' => $end->format('Y-m-d'),
                'segment' => $segment,
            ],
            'segmentOptions' => $this->segmentOptions(),
            'anchor_explanation' => __('Cohorts are anchored on each player\'s first meaningful gameplay activity day (first non-system/admin event log). Retention means they returned for any later gameplay-active day.'),
            'retention_days' => self::RETENTION_DAYS,
            'summary' => $this->summary($cohortRows),
            'cohorts' => $cohortRows,
            'trends' => $this->trendSeries($cohortRows),
            'roundRetention' => $this->roundRetention($activeRound, $cohortRows),
            'segments' => $this->segmentComparisons($start, $end, $activeRound),
            'churn' => $this->churnSignals(),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function cohortDateWindow(Request $request): array
    {
        $end = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $start = $request->date('from')?->startOfDay() ?? now()->subDays(55)->startOfDay();

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function segmentOptions(): array
    {
        return [
            ['value' => 'all', 'label' => __('All starters')],
            ['value' => 'onboarding_completed', 'label' => __('Onboarding completed')],
            ['value' => 'onboarding_incomplete', 'label' => __('Onboarding incomplete')],
            ['value' => 'mission_started', 'label' => __('Started a mission')],
            ['value' => 'mining_active', 'label' => __('Completed mining')],
            ['value' => 'current_round_starters', 'label' => __('Current round starters')],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildCohorts(Carbon $start, Carbon $end, string $segment, ?GameRound $activeRound): array
    {
        $anchors = $this->firstActivityAnchors($start, $end);
        if ($anchors->isEmpty()) {
            return [];
        }

        $segmentSets = $this->segmentUserSets();
        $eligibleUserIds = $this->eligibleUserIdsForSegment($segment, $segmentSets, $activeRound);

        if ($eligibleUserIds !== null) {
            $anchors = $anchors->filter(fn (array $row) => isset($eligibleUserIds[$row['user_id']]));
        }

        if ($anchors->isEmpty()) {
            return [];
        }

        $activeDays = $this->activityDaysForUsers($anchors->pluck('user_id')->all());
        $cohorts = [];

        foreach ($anchors->groupBy('anchor_day') as $anchorDay => $rows) {
            $userIds = $rows->pluck('user_id')->map(fn ($id) => (int) $id)->all();
            $size = count($userIds);
            $metrics = [];

            foreach (self::RETENTION_DAYS as $day) {
                $retained = 0;
                $eligible = 0;
                $anchorDate = Carbon::parse($anchorDay)->startOfDay();

                foreach ($userIds as $userId) {
                    if ($anchorDate->copy()->addDays($day)->greaterThan(now()->endOfDay())) {
                        continue;
                    }

                    $eligible++;
                    $days = $activeDays[$userId] ?? [];
                    if (in_array($anchorDay, $days, true) && in_array($anchorDate->copy()->addDays($day)->format('Y-m-d'), $days, true)) {
                        $retained++;
                    }
                }

                $metrics[$day] = [
                    'eligible' => $eligible,
                    'retained' => $retained,
                    'percent' => $eligible > 0 ? round(($retained / $eligible) * 100, 1) : null,
                ];
            }

            $cohorts[] = [
                'anchor_day' => $anchorDay,
                'cohort_size' => $size,
                'is_current_round' => $activeRound !== null
                    && Carbon::parse($anchorDay)->between($activeRound->start_at?->copy()->startOfDay(), ($activeRound->end_at ?? now())->copy()->endOfDay()),
                'metrics' => $metrics,
            ];
        }

        usort($cohorts, fn ($a, $b) => strcmp($b['anchor_day'], $a['anchor_day']));

        return $cohorts;
    }

    /**
     * @return Collection<int, array{user_id: int, anchor_day: string}>
     */
    private function firstActivityAnchors(Carbon $start, Carbon $end): Collection
    {
        return EventLog::query()
            ->whereNotIn('category', ['system', 'admin'])
            ->selectRaw('user_id, DATE(MIN(happened_at)) as anchor_day')
            ->groupBy('user_id')
            ->havingRaw('DATE(MIN(happened_at)) between ? and ?', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->get()
            ->map(fn ($row) => [
                'user_id' => (int) $row->user_id,
                'anchor_day' => (string) $row->anchor_day,
            ]);
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, list<string>>
     */
    private function activityDaysForUsers(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $rows = EventLog::query()
            ->whereIn('user_id', $userIds)
            ->whereNotIn('category', ['system', 'admin'])
            ->selectRaw('user_id, DATE(happened_at) as active_day')
            ->distinct()
            ->orderBy('active_day')
            ->get();

        $days = [];
        foreach ($rows as $row) {
            $days[(int) $row->user_id][] = (string) $row->active_day;
        }

        return $days;
    }

    /**
     * @return array<string, array<int, bool>>
     */
    private function segmentUserSets(): array
    {
        return [
            'onboarding_completed' => PlayerProfile::query()
                ->whereNotNull('onboarding_completed_at')
                ->pluck('user_id')
                ->flip()
                ->map(fn () => true)
                ->all(),
            'onboarding_incomplete' => PlayerProfile::query()
                ->whereNull('onboarding_completed_at')
                ->pluck('user_id')
                ->flip()
                ->map(fn () => true)
                ->all(),
            'mission_started' => MissionRun::query()
                ->whereNotNull('started_at')
                ->distinct()
                ->pluck('user_id')
                ->flip()
                ->map(fn () => true)
                ->all(),
            'mining_active' => EventLog::query()
                ->where('category', 'mining')
                ->distinct()
                ->pluck('user_id')
                ->flip()
                ->map(fn () => true)
                ->all(),
        ];
    }

    /**
     * @param  array<string, array<int, bool>>  $segmentSets
     * @return array<int, bool>|null
     */
    private function eligibleUserIdsForSegment(string $segment, array $segmentSets, ?GameRound $activeRound): ?array
    {
        if ($segment === 'all') {
            return null;
        }

        if ($segment === 'current_round_starters') {
            if ($activeRound === null || $activeRound->start_at === null) {
                return [];
            }

            return EventLog::query()
                ->whereNotIn('category', ['system', 'admin'])
                ->selectRaw('user_id, DATE(MIN(happened_at)) as anchor_day')
                ->groupBy('user_id')
                ->havingRaw('DATE(MIN(happened_at)) >= ?', [$activeRound->start_at->format('Y-m-d')])
                ->get()
                ->pluck('user_id')
                ->flip()
                ->map(fn () => true)
                ->all();
        }

        return $segmentSets[$segment] ?? [];
    }

    /**
     * @param  list<array<string, mixed>>  $cohortRows
     * @return array<string, mixed>
     */
    private function summary(array $cohortRows): array
    {
        $summary = [
            'cohorts' => count($cohortRows),
            'players' => array_sum(array_map(fn ($row) => $row['cohort_size'], $cohortRows)),
        ];

        foreach (self::RETENTION_DAYS as $day) {
            $eligible = 0;
            $retained = 0;
            foreach ($cohortRows as $row) {
                $eligible += (int) ($row['metrics'][$day]['eligible'] ?? 0);
                $retained += (int) ($row['metrics'][$day]['retained'] ?? 0);
            }

            $summary['d'.$day] = [
                'eligible' => $eligible,
                'retained' => $retained,
                'percent' => $eligible > 0 ? round(($retained / $eligible) * 100, 1) : null,
            ];
        }

        return $summary;
    }

    /**
     * @param  list<array<string, mixed>>  $cohortRows
     * @return array<string, list<array{label: string, value: float|int, percent: float}>>
     */
    private function trendSeries(array $cohortRows): array
    {
        $rows = array_reverse(array_slice($cohortRows, 0, 12));

        return [
            'd1' => $this->toBarSeries($rows, 1),
            'd7' => $this->toBarSeries($rows, 7),
            'd30' => $this->toBarSeries($rows, 30),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{label: string, value: float|int, percent: float}>
     */
    private function toBarSeries(array $rows, int $day): array
    {
        $values = array_map(
            fn ($row) => (float) ($row['metrics'][$day]['percent'] ?? 0),
            $rows,
        );
        $max = max([1.0, ...$values]);

        return array_map(function (array $row) use ($day, $max) {
            $value = (float) ($row['metrics'][$day]['percent'] ?? 0);

            return [
                'label' => $row['anchor_day'],
                'value' => $value,
                'percent' => round(($value / $max) * 100, 1),
            ];
        }, $rows);
    }

    /**
     * @param  list<array<string, mixed>>  $cohortRows
     * @return array<string, mixed>
     */
    private function roundRetention(?GameRound $round, array $cohortRows): array
    {
        if ($round === null || $round->start_at === null) {
            return ['available' => false];
        }

        $roundCohorts = array_values(array_filter($cohortRows, fn ($row) => $row['is_current_round']));
        $firstWeekStart = $round->start_at->copy()->startOfDay();
        $firstWeekEnd = $round->start_at->copy()->addDays(6)->endOfDay();
        $last7Start = now()->copy()->subDays(6)->startOfDay();

        $earlyRoundActive = EventLog::query()
            ->whereNotIn('category', ['system', 'admin'])
            ->whereBetween('happened_at', [$firstWeekStart, $firstWeekEnd])
            ->distinct()
            ->pluck('user_id');

        $stillActive = EventLog::query()
            ->whereNotIn('category', ['system', 'admin'])
            ->whereBetween('happened_at', [$last7Start, now()->endOfDay()])
            ->whereIn('user_id', $earlyRoundActive)
            ->distinct()
            ->count('user_id');

        $earlyCount = $earlyRoundActive->unique()->count();

        return [
            'available' => true,
            'round_name' => $round->name,
            'current_round_cohorts' => count($roundCohorts),
            'current_round_starters' => array_sum(array_map(fn ($row) => $row['cohort_size'], $roundCohorts)),
            'week1_returning_recently' => [
                'eligible' => $earlyCount,
                'retained' => $stillActive,
                'percent' => $earlyCount > 0 ? round(($stillActive / $earlyCount) * 100, 1) : null,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function segmentComparisons(Carbon $start, Carbon $end, ?GameRound $activeRound): array
    {
        $segments = ['all', 'onboarding_completed', 'mission_started', 'mining_active'];
        $segmentSets = $this->segmentUserSets();
        $rows = [];

        foreach ($segments as $segment) {
            $cohorts = $this->buildCohorts($start, $end, $segment, $activeRound);
            $summary = $this->summary($cohorts);
            $rows[] = [
                'segment' => $segment,
                'label' => collect($this->segmentOptions())->firstWhere('value', $segment)['label'] ?? $segment,
                'cohorts' => $summary['cohorts'] ?? 0,
                'players' => $summary['players'] ?? 0,
                'd1' => $summary['d1']['percent'] ?? null,
                'd7' => $summary['d7']['percent'] ?? null,
                'd30' => $summary['d30']['percent'] ?? null,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function churnSignals(): array
    {
        $active7to14 = EventLog::query()
            ->whereNotIn('category', ['system', 'admin'])
            ->whereBetween('happened_at', [now()->subDays(14)->startOfDay(), now()->subDays(7)->endOfDay()])
            ->distinct()
            ->pluck('user_id');

        $activeLast7 = EventLog::query()
            ->whereNotIn('category', ['system', 'admin'])
            ->whereBetween('happened_at', [now()->subDays(6)->startOfDay(), now()->endOfDay()])
            ->distinct()
            ->pluck('user_id')
            ->flip();

        $cooling = $active7to14->filter(fn ($id) => ! isset($activeLast7[$id]))->count();

        $noMission = PlayerProfile::query()
            ->whereDoesntHave('user.missionRuns')
            ->count();

        $noMining = PlayerProfile::query()
            ->whereDoesntHave('user.eventLogs', fn ($q) => $q->where('category', 'mining'))
            ->count();

        return [
            'cooling_off_players' => $cooling,
            'never_started_mission' => $noMission,
            'never_completed_mining' => $noMining,
        ];
    }
}
