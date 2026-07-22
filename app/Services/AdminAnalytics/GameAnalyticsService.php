<?php

namespace App\Services\AdminAnalytics;

use App\Enums\MissionRunOutcome;
use App\Enums\MissionRunStatus;
use App\Models\EventLog;
use App\Models\GameRound;
use App\Models\Mission;
use App\Models\MissionRun;
use App\Models\PlayerProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aggregated live-ops metrics from gameplay tables (read-only).
 */
final class GameAnalyticsService
{
  /**
   * @return array<string, mixed>
   */
  public function build(Request $request): array
  {
    $range = AnalyticsTimeRange::fromRequest($request);

    return [
      'range' => $range->toMeta(),
      'round_health' => $this->roundHealth($range->round),
      'kpis' => $this->kpis($range),
      'comparison' => $this->periodComparison($range),
      'charts' => [
        'daily_active_players' => $this->dailyActivePlayersSeries($range),
        'mission_completions_daily' => $this->missionCompletionsDaily($range),
        'economy_sources_vs_sinks' => $this->economySourceSinkBars($range),
      ],
      'economy' => $this->economyDetail($range),
      'missions' => $this->missionPerformance($range),
      'progression' => $this->progressionMetrics($range),
      'presets' => $this->presetOptions(),
    ];
  }

  /**
   * @return list<array{value: string, label: string}>
   */
  private function presetOptions(): array
  {
    return [
      ['value' => AnalyticsTimeRange::PRESET_ROUND, 'label' => __('Current round')],
      ['value' => AnalyticsTimeRange::PRESET_TODAY, 'label' => __('Today')],
      ['value' => AnalyticsTimeRange::PRESET_7D, 'label' => __('Last 7 days')],
      ['value' => AnalyticsTimeRange::PRESET_28D, 'label' => __('Last 28 days')],
      ['value' => AnalyticsTimeRange::PRESET_LIFETIME, 'label' => __('Lifetime')],
      ['value' => AnalyticsTimeRange::PRESET_CUSTOM, 'label' => __('Custom range')],
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function roundHealth(?GameRound $round): array
  {
    if ($round === null) {
      return [
        'active' => false,
        'message' => __('No game round configured.'),
      ];
    }

    $totalDays = max(1, (int) $round->duration_weeks * 7);
    $elapsed = $round->start_at ? max(0, $round->start_at->diffInDays(now())) : 0;
    $remaining = $round->end_at && $round->end_at->isFuture()
      ? now()->diffInDays($round->end_at)
      : 0;

    return [
      'active' => (bool) $round->is_active,
      'name' => $round->name,
      'sequence' => $round->sequence,
      'status' => $round->lifecycleLabel(),
      'start_at' => $round->start_at?->toIso8601String(),
      'end_at' => $round->end_at?->toIso8601String(),
      'day_of_round' => min($totalDays, $elapsed + 1),
      'total_days' => $totalDays,
      'days_remaining' => $remaining,
      'progress_percent' => min(100, (int) round(($elapsed / $totalDays) * 100)),
    ];
  }

  /**
   * @return array<string, int|float|null>
   */
  private function kpis(AnalyticsTimeRange $range): array
  {
    $todayStart = now()->startOfDay();
    $weekStart = now()->subDays(6)->startOfDay();

    $dauToday = $this->distinctActivePlayers($todayStart, now());
    $wau = $this->distinctActivePlayers($weekStart, now());

    $periodActive = $this->distinctActivePlayers($range->start, $range->end);
    $newPlayers = User::query()
      ->whereBetween('created_at', [$range->start, $range->end])
      ->whereHas('playerProfile')
      ->count();

    $roundParticipants = $range->round
      ? $this->distinctActivePlayers($range->round->start_at ?? $range->start, $range->end)
      : $periodActive;

    $missionsCompleted = $this->missionQuery($range->start, $range->end)
      ->where('status', MissionRunStatus::Completed)
      ->count();

    $missionsPerActive = $periodActive > 0
      ? round($missionsCompleted / $periodActive, 2)
      : null;

    $missionRewards = $this->sumMissionRewards($range->start, $range->end);
    $miningOps = $this->miningOperationsCount($range->start, $range->end);
    $playersOnMissions = $this->missionQuery($range->start, $range->end)
      ->distinct('user_id')
      ->count('user_id');
    $playersMining = EventLog::query()
      ->whereBetween('happened_at', [$range->start, $range->end])
      ->where('category', 'mining')
      ->distinct('user_id')
      ->count('user_id');

    return [
      'dau_today' => $dauToday,
      'wau' => $wau,
      'active_players_period' => $periodActive,
      'new_players_period' => $newPlayers,
      'round_participants' => $roundParticipants,
      'missions_completed' => $missionsCompleted,
      'avg_missions_per_active' => $missionsPerActive,
      'mission_reward_credits' => $missionRewards['credits'],
      'mission_reward_resources' => $missionRewards['resources'],
      'mining_operations' => $miningOps,
      'players_on_missions' => $playersOnMissions,
      'players_mining' => $playersMining,
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function periodComparison(AnalyticsTimeRange $range): array
  {
    if ($range->compareStart === null || $range->compareEnd === null) {
      return ['available' => false];
    }

    $current = [
      'active_players' => $this->distinctActivePlayers($range->start, $range->end),
      'missions_completed' => $this->missionQuery($range->start, $range->end)
        ->where('status', MissionRunStatus::Completed)
        ->count(),
      'rewards' => $this->sumMissionRewards($range->start, $range->end),
      'mining_operations' => $this->miningOperationsCount($range->start, $range->end),
    ];

    $previous = [
      'active_players' => $this->distinctActivePlayers($range->compareStart, $range->compareEnd),
      'missions_completed' => $this->missionQuery($range->compareStart, $range->compareEnd)
        ->where('status', MissionRunStatus::Completed)
        ->count(),
      'rewards' => $this->sumMissionRewards($range->compareStart, $range->compareEnd),
      'mining_operations' => $this->miningOperationsCount($range->compareStart, $range->compareEnd),
    ];

    return [
      'available' => true,
      'label' => $range->preset === AnalyticsTimeRange::PRESET_ROUND
        ? __('vs previous round (same calendar span)')
        : __('vs previous period'),
      'current' => $current,
      'previous' => $previous,
      'delta' => [
        'active_players' => $this->deltaPercent($current['active_players'], $previous['active_players']),
        'missions_completed' => $this->deltaPercent($current['missions_completed'], $previous['missions_completed']),
        'mission_credits' => $this->deltaPercent($current['rewards']['credits'], $previous['rewards']['credits']),
        'mining_operations' => $this->deltaPercent($current['mining_operations'], $previous['mining_operations']),
      ],
    ];
  }

  private function deltaPercent(int|float $current, int|float $previous): ?float
  {
    if ($previous == 0) {
      return $current > 0 ? 100.0 : null;
    }

    return round((($current - $previous) / $previous) * 100, 1);
  }

  private function distinctActivePlayers(Carbon $start, Carbon $end): int
  {
    return (int) EventLog::query()
      ->whereBetween('happened_at', [$start, $end])
      ->whereNotIn('category', ['system', 'admin'])
      ->distinct()
      ->count('user_id');
  }

  /**
   * @return \Illuminate\Database\Eloquent\Builder<MissionRun>
   */
  private function missionQuery(Carbon $start, Carbon $end)
  {
    return MissionRun::query()->where(function ($q) use ($start, $end): void {
      $q->whereBetween('started_at', [$start, $end])
        ->orWhereBetween('updated_at', [$start, $end]);
    });
  }

  /**
   * @return array{credits: int, resources: int, iron: int, crystal: int, gas: int}
   */
  private function sumMissionRewards(Carbon $start, Carbon $end): array
  {
    $row = MissionRun::query()
      ->where('status', MissionRunStatus::Completed)
      ->whereBetween('updated_at', [$start, $end])
      ->selectRaw('COALESCE(SUM(reward_credits),0) as credits')
      ->selectRaw('COALESCE(SUM(reward_iron),0) as iron')
      ->selectRaw('COALESCE(SUM(reward_crystal),0) as crystal')
      ->selectRaw('COALESCE(SUM(reward_gas),0) as gas')
      ->first();

    $iron = (int) ($row->iron ?? 0);
    $crystal = (int) ($row->crystal ?? 0);
    $gas = (int) ($row->gas ?? 0);

    return [
      'credits' => (int) ($row->credits ?? 0),
      'iron' => $iron,
      'crystal' => $crystal,
      'gas' => $gas,
      'resources' => $iron + $crystal + $gas,
    ];
  }

  private function miningOperationsCount(Carbon $start, Carbon $end): int
  {
    return EventLog::query()
      ->whereBetween('happened_at', [$start, $end])
      ->where('category', 'mining')
      ->count();
  }

  /**
   * @return list<array{label: string, value: int, percent: float}>
   */
  private function dailyActivePlayersSeries(AnalyticsTimeRange $range): array
  {
    $driver = DB::getDriverName();
    $dateExpr = $driver === 'sqlite'
      ? "strftime('%Y-%m-%d', happened_at)"
      : 'DATE(happened_at)';

    $rows = EventLog::query()
      ->whereBetween('happened_at', [$range->start, $range->end])
      ->whereNotIn('category', ['system', 'admin'])
      ->selectRaw("{$dateExpr} as day")
      ->selectRaw('COUNT(DISTINCT user_id) as players')
      ->groupBy('day')
      ->orderBy('day')
      ->get();

    $values = $rows->pluck('players')->map(fn ($v) => (int) $v)->all();

    return $this->barItems(
      $rows->map(fn ($r) => [
        'label' => $r->day,
        'value' => (int) $r->players,
      ])->all(),
      $values,
    );
  }

  /**
   * @return list<array{label: string, value: int, percent: float}>
   */
  private function missionCompletionsDaily(AnalyticsTimeRange $range): array
  {
    $driver = DB::getDriverName();
    $dateExpr = $driver === 'sqlite'
      ? "strftime('%Y-%m-%d', updated_at)"
      : 'DATE(updated_at)';

    $rows = MissionRun::query()
      ->where('status', MissionRunStatus::Completed)
      ->whereBetween('updated_at', [$range->start, $range->end])
      ->selectRaw("{$dateExpr} as day")
      ->selectRaw('COUNT(*) as total')
      ->groupBy('day')
      ->orderBy('day')
      ->get();

    $values = $rows->pluck('total')->map(fn ($v) => (int) $v)->all();

    return $this->barItems(
      $rows->map(fn ($r) => ['label' => $r->day, 'value' => (int) $r->total])->all(),
      $values,
    );
  }

  /**
   * @return list<array{label: string, value: int, percent: float}>
   */
  private function economySourceSinkBars(AnalyticsTimeRange $range): array
  {
    $rewards = $this->sumMissionRewards($range->start, $range->end);
    $dailyCredits = $this->sumDailyRewardCredits($range->start, $range->end);
    $repairCredits = $this->sumRepairCredits($range->start, $range->end);

    $items = [
      ['label' => __('Mission credits (paid)'), 'value' => $rewards['credits']],
      ['label' => __('Daily reward credits (est.)'), 'value' => $dailyCredits],
      ['label' => __('Ship repair credits (est.)'), 'value' => $repairCredits],
      ['label' => __('Mission iron'), 'value' => $rewards['iron']],
      ['label' => __('Mission crystal'), 'value' => $rewards['crystal']],
      ['label' => __('Mission gas'), 'value' => $rewards['gas']],
      ['label' => __('Mining runs'), 'value' => $this->miningOperationsCount($range->start, $range->end)],
    ];

    $values = array_column($items, 'value');

    return $this->barItems($items, $values);
  }

  private function sumDailyRewardCredits(Carbon $start, Carbon $end): int
  {
    $total = 0;
    EventLog::query()
      ->whereBetween('happened_at', [$start, $end])
      ->whereIn('category', ['reward', 'retention'])
      ->where('title', 'like', '%Daily%')
      ->lazyById()
      ->each(function (EventLog $log) use (&$total): void {
        if (preg_match('/(\d[\d,]*)\s*CR/i', $log->body, $m)) {
          $total += (int) str_replace(',', '', $m[1]);
        }
      });

    return $total;
  }

  private function sumRepairCredits(Carbon $start, Carbon $end): int
  {
    $total = 0;
    EventLog::query()
      ->whereBetween('happened_at', [$start, $end])
      ->where('category', 'fleet')
      ->where('title', 'Ship repaired')
      ->lazyById()
      ->each(function (EventLog $log) use (&$total): void {
        if (preg_match('/(\d[\d,]*)\s*CR/i', $log->body, $m)) {
          $total += (int) str_replace(',', '', $m[1]);
        }
      });

    return $total;
  }

  /**
   * @param  list<array{label: string, value: int}>  $items
   * @param  list<int>  $values
   * @return list<array{label: string, value: int, percent: float}>
   */
  private function barItems(array $items, array $values): array
  {
    if ($values === []) {
      return [];
    }

    $max = max(array_map(fn ($v) => (float) $v, $values));
    if ($max < 1) {
      $max = 1.0;
    }

    return array_map(function (array $item) use ($max) {
      $item['percent'] = round(((float) $item['value'] / $max) * 100, 1);

      return $item;
    }, $items);
  }

  /**
   * @return array<string, mixed>
   */
  private function economyDetail(AnalyticsTimeRange $range): array
  {
    $rewards = $this->sumMissionRewards($range->start, $range->end);
    $active = max(1, $this->distinctActivePlayers($range->start, $range->end));

    return [
      'sources' => [
        'mission_credits' => $rewards['credits'],
        'mission_resources' => $rewards['resources'],
        'daily_reward_credits_est' => $this->sumDailyRewardCredits($range->start, $range->end),
        'mining_operation_count' => $this->miningOperationsCount($range->start, $range->end),
      ],
      'sinks' => [
        'ship_repair_credits_est' => $this->sumRepairCredits($range->start, $range->end),
        'note' => __('Mine costs and other sinks are not fully logged yet; repair + mission payouts are the best available signals.'),
      ],
      'per_active_player' => [
        'credits_from_missions' => round($rewards['credits'] / $active, 1),
        'missions_completed' => round(
          $this->missionQuery($range->start, $range->end)->where('status', MissionRunStatus::Completed)->count() / $active,
          2,
        ),
      ],
      'mission_vs_mining' => [
        'mission_credits' => $rewards['credits'],
        'mining_runs' => $this->miningOperationsCount($range->start, $range->end),
        'note' => __('Mining output amounts are not stored in event logs; compare mission credit volume to mining run volume.'),
      ],
    ];
  }

  /**
   * @return list<array<string, mixed>>
   */
  private function missionPerformance(AnalyticsTimeRange $range): array
  {
    $missionIds = MissionRun::query()
      ->where(function ($q) use ($range): void {
        $q->whereBetween('started_at', [$range->start, $range->end])
          ->orWhereBetween('updated_at', [$range->start, $range->end]);
      })
      ->distinct()
      ->pluck('mission_id');

    if ($missionIds->isEmpty()) {
      return [];
    }

    $titles = Mission::query()->whereIn('id', $missionIds)->pluck('title', 'id');

    $stats = MissionRun::query()
      ->whereIn('mission_id', $missionIds)
      ->where(function ($q) use ($range): void {
        $q->whereBetween('started_at', [$range->start, $range->end])
          ->orWhereBetween('updated_at', [$range->start, $range->end]);
      })
      ->select('mission_id')
      ->selectRaw('COUNT(*) as attempts')
      ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed', [MissionRunStatus::Completed->value])
      ->selectRaw('SUM(CASE WHEN status = ? OR outcome = ? THEN 1 ELSE 0 END) as failed', [
        MissionRunStatus::Failed->value,
        MissionRunOutcome::Failure->value,
      ])
      ->groupBy('mission_id')
      ->get();

    $rows = [];
    foreach ($stats as $row) {
      $attempts = (int) $row->attempts;
      $completed = (int) $row->completed;
      $failed = (int) $row->failed;
      $avgDuration = $this->averageMissionDurationMinutes((int) $row->mission_id, $range);

      $rows[] = [
        'mission_id' => (int) $row->mission_id,
        'title' => $titles[$row->mission_id] ?? __('Mission #:id', ['id' => $row->mission_id]),
        'attempts' => $attempts,
        'completed' => $completed,
        'failed' => $failed,
        'completion_rate' => $attempts > 0 ? round(($completed / $attempts) * 100, 1) : null,
        'avg_duration_minutes' => $avgDuration,
      ];
    }

    usort($rows, fn ($a, $b) => $b['attempts'] <=> $a['attempts']);

    return array_slice($rows, 0, 15);
  }

  private function averageMissionDurationMinutes(int $missionId, AnalyticsTimeRange $range): ?float
  {
    $runs = MissionRun::query()
      ->where('mission_id', $missionId)
      ->whereNotNull('started_at')
      ->whereNotNull('ends_at')
      ->where(function ($q) use ($range): void {
        $q->whereBetween('started_at', [$range->start, $range->end])
          ->orWhereBetween('updated_at', [$range->start, $range->end]);
      })
      ->get(['started_at', 'ends_at']);

    if ($runs->isEmpty()) {
      return null;
    }

    $total = 0;
    foreach ($runs as $run) {
      $total += $run->started_at->diffInMinutes($run->ends_at);
    }

    return round($total / $runs->count(), 1);
  }

  /**
   * @return array<string, mixed>
   */
  private function progressionMetrics(AnalyticsTimeRange $range): array
  {
    $profiles = PlayerProfile::query();
    $avgLevel = (float) $profiles->avg('level');
    $avgXp = (float) $profiles->avg('experience');

    $milestones = [
      'level_2_plus' => PlayerProfile::query()->where('level', '>=', 2)->count(),
      'level_5_plus' => PlayerProfile::query()->where('level', '>=', 5)->count(),
      'level_10_plus' => PlayerProfile::query()->where('level', '>=', 10)->count(),
    ];

    $newInPeriod = PlayerProfile::query()
      ->whereBetween('created_at', [$range->start, $range->end])
      ->count();

    $onboardingIncomplete = Schema::hasColumn('player_profiles', 'onboarding_completed_at')
      ? PlayerProfile::query()->whereNull('onboarding_completed_at')->count()
      : null;

    return [
      'avg_level' => round($avgLevel, 2),
      'avg_experience' => round($avgXp, 0),
      'milestones' => $milestones,
      'new_profiles_in_period' => $newInPeriod,
      'onboarding_incomplete' => $onboardingIncomplete,
      'note' => __('Level stats are current snapshots; use new profiles + activity KPIs for period drop-off signals.'),
    ];
  }
}
