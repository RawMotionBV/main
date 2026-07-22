<?php

namespace App\Services\AdminBalance;

use App\Models\GameRound;
use App\Models\Mission;
use App\Models\MiningAction;
use App\Models\ResearchDefinition;
use App\Models\ShipDefinition;
use App\Models\ShipTemplate;
use App\Models\TimedQueueItem;
use App\Enums\TimedQueueStatus;
use App\Support\GalacticSettings;
use App\Support\GameAdminSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class BalanceDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function build(Request $request): array
    {
        $missionRisk = $request->string('mission_risk')->toString();
        $showInactiveMissions = $request->boolean('show_inactive_missions');
        $showInactiveMines = $request->boolean('show_inactive_mines');
        $resourceFilter = $request->string('mine_resource')->toString();

        $roundWeeks = (int) GalacticSettings::get('rounds.default_duration_weeks', 4);
        $roundMinutes = BalanceMetrics::roundLengthMinutes($roundWeeks);

        $activeRound = Schema::hasTable('game_rounds') ? GameRound::active() : null;

        $missions = $this->missionRows($missionRisk, $showInactiveMissions);
        $mines = $this->mineRows($showInactiveMines, $resourceFilter);
        $ships = $this->shipRows();

        return [
            'filters' => [
                'mission_risk' => $missionRisk,
                'show_inactive_missions' => $showInactiveMissions,
                'show_inactive_mines' => $showInactiveMines,
                'mine_resource' => $resourceFilter,
            ],
            'summary' => $this->summary($missions, $mines, $ships),
            'pacing' => $this->pacing($roundWeeks, $roundMinutes, $activeRound, $missions, $mines, $ships),
            'globalBalance' => $this->globalBalanceSettings(),
            'warnings' => $this->warnings($missions, $mines, $roundMinutes),
            'missions' => $missions,
            'mines' => $mines,
            'ships' => $ships,
            'queues' => $this->queueSummary(),
            'charts' => [
                'mission_credits_per_hour' => $this->missionCreditsChart($missions),
                'mine_output_per_hour' => $this->mineOutputChart($mines),
            ],
            'missionRiskOptions' => $this->missionRiskOptions($missions),
            'mineResourceOptions' => $this->mineResourceOptions($mines),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function missionRows(string $riskFilter, bool $showInactive): array
    {
        $query = Mission::query()->orderBy('duration_minutes');
        if (! $showInactive) {
            $query->where('is_active', true);
        }
        if ($riskFilter !== '' && $riskFilter !== 'all') {
            $query->where('risk_level', $riskFilter);
        }

        $rows = [];
        foreach ($query->get() as $mission) {
            $duration = max(1, (int) $mission->duration_minutes);
            $rows[] = [
                'id' => $mission->id,
                'title' => $mission->title,
                'is_active' => $mission->is_active,
                'risk' => $mission->risk_level->value,
                'duration_minutes' => $mission->duration_minutes,
                'duration_band' => BalanceMetrics::durationBand($duration),
                'reward_credits' => $mission->reward_credits,
                'reward_iron' => $mission->reward_iron,
                'reward_crystal' => $mission->reward_crystal,
                'reward_gas' => $mission->reward_gas,
                'credits_per_hour' => BalanceMetrics::perHour($mission->reward_credits, $duration),
                'resources_per_hour' => BalanceMetrics::resourceScorePerHour(
                    $mission->reward_iron,
                    $mission->reward_crystal,
                    $mission->reward_gas,
                    $duration,
                ),
                'edit_url' => route('admin.missions.edit', $mission),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mineRows(bool $showInactive, string $resourceFilter): array
    {
        if (! GameAdminSchema::isReady() || ! Schema::hasTable('mining_actions')) {
            return [];
        }

        $query = MiningAction::query()->ordered();
        if (! $showInactive) {
            $query->where('is_active', true);
        }
        if ($resourceFilter !== '' && $resourceFilter !== 'all') {
            $query->where('resource_output_type', $resourceFilter);
        }

        $rows = [];
        foreach ($query->get() as $mine) {
            $cooldown = max(0, (int) $mine->cooldown_minutes);
            $rewards = $mine->rewards ?? [];
            $costs = $mine->costs ?? [];
            $rows[] = [
                'id' => $mine->id,
                'key' => $mine->key,
                'title' => $mine->title,
                'is_active' => $mine->is_active,
                'resource_output_type' => $mine->resource_output_type ?? '—',
                'production_amount' => $mine->production_amount,
                'cooldown_minutes' => $mine->cooldown_minutes,
                'build_duration_minutes' => $mine->build_duration_minutes,
                'research_duration_minutes' => $mine->research_duration_minutes,
                'upgrade_duration_minutes' => $mine->upgrade_duration_minutes,
                'costs_total' => BalanceMetrics::costsTotal($costs),
                'rewards_total' => BalanceMetrics::rewardsTotal($rewards),
                'output_per_hour' => BalanceMetrics::mineOutputPerHour($mine->production_amount, max(1, $cooldown)),
                'build_band' => BalanceMetrics::durationBand(max(1, (int) $mine->build_duration_minutes)),
                'edit_url' => route('admin.mining-actions.edit', $mine),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function shipRows(): array
    {
        if (! Schema::hasTable('ship_templates')) {
            return [];
        }

        $rows = [];
        foreach (ShipTemplate::query()->orderBy('name')->get() as $ship) {
            $build = (int) $ship->build_duration_minutes;
            $research = (int) $ship->research_duration_minutes;
            $rows[] = [
                'id' => $ship->id,
                'name' => $ship->name,
                'ship_class' => $ship->ship_class,
                'is_active' => $ship->is_active,
                'build_duration_minutes' => $build,
                'research_duration_minutes' => $research,
                'repair_cost_credits' => $ship->repair_cost_credits,
                'build_band' => BalanceMetrics::durationBand(max(1, $build ?: 1)),
                'research_band' => BalanceMetrics::durationBand(max(1, $research ?: 1)),
                'edit_url' => route('admin.ship-templates.edit', $ship),
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $missions
     * @param  list<array<string, mixed>>  $mines
     * @param  list<array<string, mixed>>  $ships
     * @return array<string, mixed>
     */
    private function summary(array $missions, array $mines, array $ships): array
    {
        $missionDurations = array_column($missions, 'duration_minutes');
        $creditsPerHour = array_filter(array_column($missions, 'credits_per_hour'), fn ($v) => $v !== null);

        return [
            'mission_count' => count($missions),
            'mine_count' => count($mines),
            'ship_template_count' => count($ships),
            'mission_duration_min' => $missionDurations === [] ? null : min($missionDurations),
            'mission_duration_max' => $missionDurations === [] ? null : max($missionDurations),
            'mission_credits_per_hour_avg' => $creditsPerHour === [] ? null : round(array_sum($creditsPerHour) / count($creditsPerHour), 2),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $missions
     * @param  list<array<string, mixed>>  $mines
     * @param  list<array<string, mixed>>  $ships
     * @return array<string, mixed>
     */
    private function pacing(int $roundWeeks, int $roundMinutes, ?GameRound $activeRound, array $missions, array $mines, array $ships): array
    {
        $avgMission = count($missions) > 0
            ? (int) round(array_sum(array_column($missions, 'duration_minutes')) / count($missions))
            : null;

        $shortestMission = count($missions) > 0 ? min(array_column($missions, 'duration_minutes')) : null;

        return [
            'default_round_weeks' => $roundWeeks,
            'round_minutes' => $roundMinutes,
            'active_round' => $activeRound ? [
                'name' => $activeRound->name,
                'weeks' => $activeRound->duration_weeks,
                'ends_at' => $activeRound->end_at?->toDateTimeString(),
            ] : null,
            'post_mission_cooldown_min' => (int) GalacticSettings::get('missions.post_resolve_cooldown_minutes', 3),
            'mining_xp_per_action' => (int) GalacticSettings::get('mining.experience_per_action', 8),
            'avg_mission_duration_min' => $avgMission,
            'theoretical_missions_per_round' => ($shortestMission && $shortestMission > 0)
                ? (int) floor($roundMinutes / $shortestMission)
                : null,
            'longest_build_min' => $ships === [] ? null : max(array_column($ships, 'build_duration_minutes')),
            'longest_research_min' => $ships === [] ? null : max(array_column($ships, 'research_duration_minutes')),
            'longest_mine_build_min' => $mines === [] ? null : max(array_column($mines, 'build_duration_minutes')),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function globalBalanceSettings(): array
    {
        $keys = [
            'balance.mission_reward_multiplier',
            'balance.mine_output_multiplier',
            'balance.mine_cooldown_multiplier',
            'balance.build_speed_multiplier',
            'balance.research_speed_multiplier',
            'queues.active_cancel_refund_percent',
            'missions.post_resolve_cooldown_minutes',
            'sectors.mining_focus_bonus_percent',
            'rounds.default_duration_weeks',
        ];

        $out = [];
        foreach ($keys as $key) {
            $out[] = [
                'key' => $key,
                'value' => GalacticSettings::get($key),
                'label' => $key,
            ];
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $missions
     * @param  list<array<string, mixed>>  $mines
     * @return list<string>
     */
    private function warnings(array $missions, array $mines, int $roundMinutes): array
    {
        $warnings = [];
        foreach ($missions as $m) {
            if ($m['duration_minutes'] < 1) {
                $warnings[] = __('Mission “:title” has invalid duration.', ['title' => $m['title']]);
            }
            if ($m['reward_credits'] === 0 && ($m['resources_per_hour'] ?? 0) == 0) {
                $warnings[] = __('Mission “:title” has no rewards.', ['title' => $m['title']]);
            }
            if (($m['credits_per_hour'] ?? 0) > 5000) {
                $warnings[] = __('Mission “:title” has very high credits/hour (helper metric).', ['title' => $m['title']]);
            }
        }
        foreach ($mines as $mine) {
            if ($mine['cooldown_minutes'] < 1) {
                $warnings[] = __('Mine “:title” has zero cooldown.', ['title' => $mine['title']]);
            }
            if ($mine['build_duration_minutes'] > $roundMinutes) {
                $warnings[] = __('Mine “:title” build time exceeds one default round.', ['title' => $mine['title']]);
            }
        }

        return array_slice($warnings, 0, 12);
    }

    /**
     * @param  list<array<string, mixed>>  $missions
     * @return list<array<string, mixed>>
     */
    private function missionCreditsChart(array $missions): array
    {
        $sorted = collect($missions)
            ->filter(fn ($m) => $m['credits_per_hour'] !== null)
            ->sortByDesc('credits_per_hour')
            ->take(8)
            ->values()
            ->all();

        $values = array_column($sorted, 'credits_per_hour');
        $percents = BalanceMetrics::barChartScale($values);

        $chart = [];
        foreach ($sorted as $i => $m) {
            $chart[] = [
                'label' => $m['title'],
                'value' => $m['credits_per_hour'],
                'percent' => $percents[$i] ?? 0,
            ];
        }

        return $chart;
    }

    /**
     * @param  list<array<string, mixed>>  $mines
     * @return list<array<string, mixed>>
     */
    private function mineOutputChart(array $mines): array
    {
        $sorted = collect($mines)
            ->filter(fn ($m) => $m['output_per_hour'] !== null)
            ->sortByDesc('output_per_hour')
            ->take(8)
            ->values()
            ->all();

        $values = array_column($sorted, 'output_per_hour');
        $percents = BalanceMetrics::barChartScale($values);

        $chart = [];
        foreach ($sorted as $i => $m) {
            $chart[] = [
                'label' => $m['title'],
                'value' => $m['output_per_hour'],
                'percent' => $percents[$i] ?? 0,
            ];
        }

        return $chart;
    }

    /**
     * @param  list<array<string, mixed>>  $missions
     * @return list<string>
     */
    private function missionRiskOptions(array $missions): array
    {
        return collect($missions)->pluck('risk')->unique()->sort()->values()->all();
    }

    /**
     * @param  list<array<string, mixed>>  $mines
     * @return list<string>
     */
    private function mineResourceOptions(array $mines): array
    {
        return collect($mines)->pluck('resource_output_type')->unique()->filter()->sort()->values()->all();
    }

    /**
     * @return array<string, int|null>
     */
    private function queueSummary(): array
    {
        if (! Schema::hasTable('timed_queue_items')) {
            return [
                'research_definitions' => null,
                'ship_definitions' => null,
                'stuck_active' => null,
            ];
        }

        return [
            'research_definitions' => Schema::hasTable('research_definitions')
                ? ResearchDefinition::query()->where('is_active', true)->count()
                : null,
            'ship_definitions' => Schema::hasTable('ship_definitions')
                ? ShipDefinition::query()->where('is_active', true)->count()
                : null,
            'stuck_active' => TimedQueueItem::query()
                ->where('status', TimedQueueStatus::Active)
                ->whereNotNull('completes_at')
                ->where('completes_at', '<', now()->subMinutes(2))
                ->count(),
        ];
    }
}
