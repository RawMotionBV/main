<?php

namespace App\Services\GameRounds;

use App\Enums\GameRoundStatus;
use App\Models\GameRound;
use App\Models\GameRoundArchive;
use App\Models\MissionRun;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Services\Admin\AdminAudit;
use App\Services\War\RoundWarRewardService;
use App\Support\GalacticSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RoundRolloverService
{
    public function __construct(
        private SeasonalPlayerResetService $playerReset,
        private RoundEndSnapshotBuilder $snapshotBuilder,
        private RoundWarRewardService $warRewards,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function preview(GameRound $round): array
    {
        $warnings = [];
        if ($round->rolled_over_at !== null || $round->archive()->exists()) {
            $warnings[] = __('This round was already rolled over.');
        }
        if (! in_array($round->status, [GameRoundStatus::Active->value, GameRoundStatus::Ending->value, 'active', 'ending'], true)) {
            $warnings[] = __('Round is not active/ending — rollover is unusual in this state.');
        }
        if (GameRound::query()->where('is_active', true)->whereKeyNot($round->id)->exists()) {
            $warnings[] = __('Another round is marked active.');
        }

        $nextSequence = ($round->sequence ?: 1) + 1;
        $defaultWeeks = (int) GalacticSettings::get('rounds.default_duration_weeks', 4);

        return [
            'round' => $round,
            'days_remaining' => $round->end_at ? max(0, now()->diffInDays($round->end_at, false)) : null,
            'ending_soon' => $round->isEndingSoon(),
            'has_ended' => $round->hasEnded(),
            'counts' => $this->impactCounts(),
            'next_round' => [
                'sequence' => $nextSequence,
                'suggested_name' => __('Season :n', ['n' => $nextSequence]),
                'duration_weeks' => $defaultWeeks,
                'start_at' => now()->startOfDay()->toDateTimeString(),
            ],
            'persist' => $this->persistList(),
            'reset' => $this->resetList(),
            'archive' => $this->archiveList(),
            'warnings' => $warnings,
            'can_execute' => $round->rolled_over_at === null && ! $round->archive()->exists(),
        ];
    }

    /**
     * @param  array{next_round_name?: string, create_next_round?: bool, reset_players?: bool, confirm_phrase?: string}  $options
     * @return array<string, mixed>
     */
    public function execute(GameRound $round, User $admin, array $options): array
    {
        if (($options['confirm_phrase'] ?? '') !== 'ROLLOVER') {
            throw ValidationException::withMessages([
                'confirm_phrase' => __('Type ROLLOVER to confirm.'),
            ]);
        }

        return DB::transaction(function () use ($round, $admin, $options) {
            /** @var GameRound $locked */
            $locked = GameRound::query()->lockForUpdate()->findOrFail($round->id);

            if ($locked->rolled_over_at !== null || $locked->archive()->exists()) {
                throw ValidationException::withMessages([
                    'round' => __('This round has already been rolled over.'),
                ]);
            }

            $summary = $this->buildArchiveSummary($locked);
            $resetReport = ['players' => [], 'skipped_player_reset' => true];

            if ($options['reset_players'] ?? true) {
                $resetReport['players'] = $this->playerReset->resetAllPlayers($locked);
                $resetReport['skipped_player_reset'] = false;
            }

            $locked->update([
                'status' => GameRoundStatus::Archived->value,
                'is_active' => false,
                'end_at' => $locked->end_at?->isFuture() ? now() : $locked->end_at,
                'rolled_over_at' => now(),
            ]);

            GameRoundArchive::query()->create([
                'game_round_id' => $locked->id,
                'triggered_by_user_id' => $admin->id,
                'archived_at' => now(),
                'report_finalized_at' => now(),
                'summary' => $summary,
                'reset_report' => $resetReport,
            ]);

            $nextRound = null;
            if ($options['create_next_round'] ?? true) {
                $weeks = (int) GalacticSettings::get('rounds.default_duration_weeks', 4);
                $start = now()->startOfDay();
                $nextRound = new GameRound([
                    'sequence' => ($locked->sequence ?: 1) + 1,
                    'name' => $options['next_round_name'] ?? __('Season :n', ['n' => ($locked->sequence ?: 1) + 1]),
                    'start_at' => $start,
                    'duration_weeks' => $weeks,
                    'status' => GameRoundStatus::Active->value,
                    'is_active' => true,
                    'notes' => __('Opened after rollover of :name', ['name' => $locked->name]),
                ]);
                $nextRound->syncEndFromDuration();
                $nextRound->syncActiveSeasonStart();
                GameRound::query()->update(['is_active' => false]);
                $nextRound->save();
            }

            $this->warRewards->grantForCompletedRound($locked, $nextRound);

            AdminAudit::log(
                $admin,
                'round.rollover',
                __('Rolled over :name — players reset: :reset', [
                    'name' => $locked->name,
                    'reset' => ($resetReport['skipped_player_reset'] ?? true) ? 'no' : 'yes',
                ]),
                'game_rounds',
                [
                    'round_id' => $locked->id,
                    'next_round_id' => $nextRound?->id,
                    'reset_report' => $resetReport,
                ],
            );

            return [
                'archived_round' => $locked->fresh(),
                'next_round' => $nextRound,
                'summary' => $summary,
                'reset_report' => $resetReport,
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function buildArchiveSummary(GameRound $round): array
    {
        return $this->snapshotBuilder->build($round);
    }

    /**
     * @return array<string, int>
     */
    private function impactCounts(): array
    {
        return [
            'players_with_profiles' => PlayerProfile::query()->count(),
            'active_mission_runs' => MissionRun::query()->whereIn('status', ['active', 'pending'])->count(),
            'total_mission_runs' => MissionRun::query()->count(),
        ];
    }

    /**
     * @return list<string>
     */
    private function persistList(): array
    {
        return [
            __('User accounts and login credentials'),
            __('Commander name, faction choice, onboarding completion flag'),
            __('Missions, factions, sectors, unlock trees and admin content definitions'),
            __('Season entity point values and balance configuration'),
            __('Global game settings and audit logs'),
            __('Frozen player_round_scores and score events for archived seasons'),
            __('Game round archives, battle logs and season reset audit records'),
        ];
    }

    /**
     * @return list<string>
     */
    private function resetList(): array
    {
        return [
            __('Player resources → starter package from config'),
            __('Ships → starter fleet (no carry-over hulls)'),
            __('Research levels → cleared'),
            __('Season unlock progress → cleared'),
            __('Planet buildings, slots and round planet assignments for the archived round'),
            __('Active/pending timed queues → cancelled'),
            __('Faction reputation → reset to neutral baseline'),
            __('Profile day counter, XP field, activity cooldowns, daily reward streaks'),
            __('Active and pending mission runs removed'),
            __('No persistent power from levels (level field reset to 1 for display only)'),
        ];
    }

    /**
     * @return list<string>
     */
    private function archiveList(): array
    {
        return [
            __('Round metadata and final dates'),
            __('Top commanders by seasonal points (player_round_scores)'),
            __('Player and mission run totals at season end'),
            __('Reset report counts on archive and season_reset_audits'),
        ];
    }

    public function markEndingRounds(): int
    {
        $updated = 0;
        $threshold = now()->addDays(3);

        GameRound::query()
            ->where('status', GameRoundStatus::Active->value)
            ->where('is_active', true)
            ->where('end_at', '<=', $threshold)
            ->each(function (GameRound $round) use (&$updated): void {
                $round->update(['status' => GameRoundStatus::Ending->value]);
                $updated++;
            });

        return $updated;
    }

    public function markEndedAsEnding(): int
    {
        return GameRound::query()
            ->whereIn('status', [GameRoundStatus::Active->value, GameRoundStatus::Ending->value])
            ->where('is_active', true)
            ->where('end_at', '<', now())
            ->update(['status' => GameRoundStatus::Ending->value]);
    }
}
