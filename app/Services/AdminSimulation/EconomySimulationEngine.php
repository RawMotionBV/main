<?php

namespace App\Services\AdminSimulation;

use App\Models\Mission;
use App\Support\GalacticSettings;
use App\Support\GameBalance;

/**
 * Deterministic economy sandbox — does not touch live player data.
 */
final class EconomySimulationEngine
{
    public const HORIZON_1_DAY = 1440;

    public const HORIZON_7_DAYS = 10080;

    public const HORIZON_28_DAYS = 40320;

    /**
     * @return array<string, mixed>
     */
    public function run(SimulationInput $input): array
    {
        $mission = $this->resolveMission($input);
        $mine = SimulationDataCatalog::mines()[$input->mineKey] ?? null;
        $missionCooldown = SimulationDataCatalog::missionCooldownMinutes();

        $horizons = [
            '1_day' => self::HORIZON_1_DAY,
            '7_days' => self::HORIZON_7_DAYS,
            '28_days' => self::HORIZON_28_DAYS,
        ];

        $snapshots = [];
        foreach ($horizons as $label => $minutes) {
            if ($minutes <= $input->horizonMinutes) {
                $snapshots[$label] = $this->simulateHorizon($input, $mission, $mine, $missionCooldown, $minutes);
            }
        }

        if (! in_array($input->horizonMinutes, array_values($horizons), true)) {
            $snapshots['custom'] = $this->simulateHorizon($input, $mission, $mine, $missionCooldown, $input->horizonMinutes);
        }

        return [
            'label' => $input->presetKey,
            'assumptions' => $this->assumptions($input, $mission, $mine, $missionCooldown),
            'mission' => $mission ? [
                'id' => $mission->id,
                'title' => $mission->title,
                'duration_minutes' => $mission->duration_minutes,
            ] : null,
            'mine' => $mine ? [
                'key' => $input->mineKey,
                'title' => $mine['title'],
                'cooldown_minutes' => $mine['cooldown_minutes'],
            ] : null,
            'horizons' => $snapshots,
            'composition' => $this->compositionForPrimaryHorizon($snapshots, $input->horizonMinutes),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $mine
     * @return array<string, mixed>
     */
    private function simulateHorizon(
        SimulationInput $input,
        ?Mission $mission,
        ?array $mine,
        int $missionCooldown,
        int $horizonMinutes,
    ): array {
        $resources = $input->startingResources;
        $missionTotals = ['credits' => 0, 'iron' => 0, 'crystal' => 0, 'gas' => 0, 'runs' => 0];
        $miningTotals = ['credits' => 0, 'iron' => 0, 'crystal' => 0, 'gas' => 0, 'runs' => 0];

        $missionMinutes = (int) floor($horizonMinutes * ($input->missionTimePercent / 100));
        $miningMinutes = (int) floor($horizonMinutes * ($input->miningTimePercent / 100));

        if ($mission && $missionMinutes > 0) {
            $cycle = max(1, $mission->duration_minutes + $missionCooldown);
            $runs = (int) floor($missionMinutes / $cycle);
            $scaled = GameBalance::scaledMissionRewards($mission, $input->commanderLevel);
            foreach ($scaled as $key => $amount) {
                $missionTotals[$key] = (int) round($amount * $runs * $input->missionRewardMultiplier);
            }
            $missionTotals['runs'] = $runs;
        }

        if ($mine && $miningMinutes > 0) {
            $cooldown = max(1, (int) round($mine['cooldown_minutes'] / $input->mineCooldownMultiplier));
            $runs = (int) floor($miningMinutes / $cooldown);
            $bonus = 1 + ($input->miningFocusBonusPercent / 100);
            for ($i = 0; $i < $runs; $i++) {
                $affordable = true;
                foreach ($mine['costs'] as $res => $cost) {
                    if (($resources[$res] ?? 0) < $cost) {
                        $affordable = false;
                        break;
                    }
                }
                if (! $affordable) {
                    break;
                }
                foreach ($mine['costs'] as $res => $cost) {
                    $resources[$res] -= $cost;
                }
                foreach ($mine['rewards'] as $res => $amount) {
                    $gain = (int) round($amount * $input->mineOutputMultiplier * $bonus);
                    $miningTotals[$res] = ($miningTotals[$res] ?? 0) + $gain;
                    $resources[$res] = ($resources[$res] ?? 0) + $gain;
                }
                $miningTotals['runs']++;
            }
        }

        $buildDuration = max(1, (int) round($input->shipBuildDurationMinutes / $input->buildSpeedMultiplier));
        $idleMinutes = (int) floor($horizonMinutes * ($input->idleTimePercent() / 100));
        $buildCompletions = (int) floor($idleMinutes / $buildDuration);

        $ending = [
            'credits' => $input->startingResources['credits'] + $missionTotals['credits'] + $miningTotals['credits'],
            'iron' => $input->startingResources['iron'] + $missionTotals['iron'] + $miningTotals['iron'],
            'crystal' => $input->startingResources['crystal'] + $missionTotals['crystal'] + $miningTotals['crystal'],
            'gas' => $input->startingResources['gas'] + $missionTotals['gas'] + $miningTotals['gas'],
        ];

        $xpPerMission = $input->missionsAssumeSuccess
            ? (int) config('galactic.progression.experience_per_mission_success', 45)
            : (int) config('galactic.progression.experience_per_mission_failure', 12);
        $startingXp = GameBalance::experienceRequiredForLevel($input->commanderLevel);
        $xpGained = ($missionTotals['runs'] * $xpPerMission)
            + ($miningTotals['runs'] * (int) GalacticSettings::get('mining.experience_per_action', 8));
        $levelEnd = GameBalance::levelFromExperience($startingXp + $xpGained);

        return [
            'horizon_minutes' => $horizonMinutes,
            'horizon_days' => round($horizonMinutes / 1440, 2),
            'ending_resources' => $ending,
            'mission_income' => $missionTotals,
            'mining_income' => $miningTotals,
            'build_completions_est' => $buildCompletions,
            'research_completions_est' => (int) floor($buildCompletions * 0.5),
            'commander_level_end_est' => max($input->commanderLevel, $levelEnd),
            'idle_minutes' => $idleMinutes,
        ];
    }

    private function resolveMission(SimulationInput $input): ?Mission
    {
        if ($input->missionId) {
            return Mission::query()->find($input->missionId);
        }

        $missions = Mission::query()->where('is_active', true)->get();
        if ($missions->isEmpty()) {
            return null;
        }

        $totalDuration = $missions->sum('duration_minutes') ?: 1;
        $avg = new Mission([
            'title' => __('Active mission pool (average)'),
            'duration_minutes' => (int) round($missions->avg('duration_minutes')),
            'reward_credits' => (int) round($missions->avg('reward_credits')),
            'reward_iron' => (int) round($missions->avg('reward_iron')),
            'reward_crystal' => (int) round($missions->avg('reward_crystal')),
            'reward_gas' => (int) round($missions->avg('reward_gas')),
        ]);
        $avg->id = 0;

        return $avg;
    }

    /**
     * @param  array<string, mixed>|null  $mine
     * @return list<string>
     */
    private function assumptions(SimulationInput $input, ?Mission $mission, ?array $mine, int $missionCooldown): array
    {
        return [
            __('Sandbox only — no live player data is read or written.'),
            __('Time split: :m% missions, :n% mining, :i% idle (not concurrent).', [
                'm' => $input->missionTimePercent,
                'n' => $input->miningTimePercent,
                'i' => $input->idleTimePercent(),
            ]),
            __('Missions run sequentially: duration + :c min cooldown per run.', ['c' => $missionCooldown]),
            $input->missionsAssumeSuccess
                ? __('Mission XP uses success value; rewards use GameBalance level scaling × reward multiplier.')
                : __('Mission XP uses failure value (pessimistic).'),
            __('Mining uses one selected operation; shared cooldown model; costs can stop mining early if resources run out.'),
            __('World events, combat, diplomacy and travel are excluded.'),
            __('Build/research completions use idle-time share ÷ adjusted durations (rough estimate).'),
            $mine
                ? __('Mine “:title” cooldown :c min (÷ cooldown multiplier).', ['title' => $mine['title'], 'c' => $mine['cooldown_minutes']])
                : __('No mine selected.'),
            $mission
                ? __('Mission “:title” (:d min).', ['title' => $mission->title, 'd' => $mission->duration_minutes])
                : __('No mission data.'),
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $snapshots
     * @return array<string, mixed>
     */
    private function compositionForPrimaryHorizon(array $snapshots, int $primaryMinutes): array
    {
        $key = match ($primaryMinutes) {
            self::HORIZON_1_DAY => '1_day',
            self::HORIZON_7_DAYS => '7_days',
            self::HORIZON_28_DAYS => '28_days',
            default => array_key_last($snapshots) ?? '1_day',
        };
        $snap = $snapshots[$key] ?? reset($snapshots);
        if (! is_array($snap)) {
            return [];
        }
        $m = $snap['mission_income']['credits'] ?? 0;
        $n = $snap['mining_income']['credits'] ?? 0;
        $total = max(1, $m + $n);

        return [
            'mission_credits_pct' => round(($m / $total) * 100, 1),
            'mining_credits_pct' => round(($n / $total) * 100, 1),
        ];
    }
}
