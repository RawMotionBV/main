<?php

namespace App\Services;

use App\Enums\MissionRiskLevel;
use App\Enums\MissionRunOutcome;
use App\Enums\MissionRunStatus;
use App\Models\EventLog;
use App\Models\GameRound;
use App\Models\Mission;
use App\Models\MissionRun;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\User;
use App\Services\Alliances\AlliancePointsService;
use App\Services\Economy\ResourceLedgerService;
use App\Support\ResourceMap;
use App\Support\GalacticSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MissionRunService
{
    public function __construct(
        private PlayerProgressionService $progressionService,
        private FactionReputationService $factionReputationService,
        private OnboardingService $onboardingService,
        private WorldEventEffectService $worldEventEffectService,
        private AlliancePointsService $alliancePointsService,
        private ResourceLedgerService $resourceLedgerService,
    ) {}

    /**
     * @throws ValidationException
     */
    public function start(User $user, Mission $mission): MissionRun
    {
        if (! $mission->is_active) {
            throw ValidationException::withMessages([
                'mission' => __('This mission is not available right now.'),
            ]);
        }

        $profile = $user->playerProfile;

        if ($profile?->mission_available_at !== null && $profile->mission_available_at->isFuture()) {
            throw ValidationException::withMessages([
                'mission' => __('Mission command channel cooling down until :time UTC.', [
                    'time' => $profile->mission_available_at->format('H:i'),
                ]),
            ]);
        }

        $maxActive = (int) GalacticSettings::get('missions.max_active_runs', 1);

        $activeCount = $user->missionRuns()
            ->where('status', MissionRunStatus::Active)
            ->count();

        if ($activeCount >= $maxActive) {
            throw ValidationException::withMessages([
                'mission' => __('You already have the maximum number of active missions (:max).', [
                    'max' => $maxActive,
                ]),
            ]);
        }

        $duplicateMissionRun = $user->missionRuns()
            ->where('mission_id', $mission->id)
            ->where('status', MissionRunStatus::Active)
            ->exists();

        if ($duplicateMissionRun) {
            throw ValidationException::withMessages([
                'mission' => __('You already have an active run for this mission.'),
            ]);
        }

        $run = DB::transaction(function () use ($user, $mission): MissionRun {
            $startedAt = now();
            $endsAt = $startedAt->copy()->addMinutes($mission->duration_minutes);

            $run = MissionRun::query()->create([
                'user_id' => $user->id,
                'mission_id' => $mission->id,
                'status' => MissionRunStatus::Active,
                'started_at' => $startedAt,
                'ends_at' => $endsAt,
            ]);

            EventLog::query()->create([
                'user_id' => $user->id,
                'category' => 'mission',
                'title' => 'Mission started',
                'body' => sprintf(
                    '%s is underway. Expected completion at %s UTC.',
                    $mission->title,
                    $endsAt->format('H:i'),
                ),
                'happened_at' => now(),
            ]);

            return $run;
        });

        $this->onboardingService->afterMissionStarted($user);

        return $run;
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function resolve(User $user, MissionRun $missionRun): void
    {
        if ($missionRun->user_id !== $user->id) {
            throw new AuthorizationException('This mission run does not belong to you.');
        }

        if ($missionRun->status !== MissionRunStatus::Active) {
            throw ValidationException::withMessages([
                'mission' => __('This mission run is not active.'),
            ]);
        }

        if ($missionRun->ends_at === null || $missionRun->ends_at->isFuture()) {
            throw ValidationException::withMessages([
                'mission' => __('This mission is still in progress.'),
            ]);
        }

        $missionRun->loadMissing('mission');
        $mission = $missionRun->mission;

        $success = false;

        DB::transaction(function () use ($user, $missionRun, $mission, &$success): void {
            $success = random_int(1, 100) <= $this->successChancePercent($mission->risk_level, $user);

            if ($success) {
                $this->completeSuccessfully($user, $missionRun, $mission);

                return;
            }

            $this->markFailed($user, $missionRun, $mission);
        });

        if ($success) {
            $this->progressionService->awardMissionExperience($user, true);
            $this->progressionService->recordSuccessfulMissionDay($user->playerProfile()->firstOrFail());

            $activeRound = GameRound::active();
            if ($activeRound) {
                $this->alliancePointsService->addMissionSuccessPoints($user, $activeRound);
            }
        } else {
            $this->progressionService->awardMissionExperience($user, false);
        }

        $this->applyMissionFactionStanding($user, $success);
    }

    /**
     * Resolve all mission runs past ends_at (scheduler / game:tick). Idempotent per run.
     *
     * @return array{processed: int, skipped: int, errors: int}
     */
    public function resolveAllDueRuns(): array
    {
        if (! GalacticSettings::get('game_tick.auto_resolve_missions', true)) {
            return ['processed' => 0, 'skipped' => 0, 'errors' => 0];
        }

        $processed = 0;
        $skipped = 0;
        $errors = 0;

        MissionRun::query()
            ->where('status', MissionRunStatus::Active)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->orderBy('id')
            ->chunkById(25, function ($runs) use (&$processed, &$skipped, &$errors): void {
                foreach ($runs as $run) {
                    $run->refresh();

                    if ($run->status !== MissionRunStatus::Active) {
                        $skipped++;

                        continue;
                    }

                    if ($run->ends_at === null || $run->ends_at->isFuture()) {
                        $skipped++;

                        continue;
                    }

                    $user = $run->user;

                    if ($user === null) {
                        $errors++;

                        continue;
                    }

                    try {
                        $this->resolve($user, $run);
                        $processed++;
                    } catch (ValidationException) {
                        $skipped++;
                    } catch (AuthorizationException) {
                        $errors++;
                    }
                }
            });

        return [
            'processed' => $processed,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    private function applyMissionFactionStanding(User $user, bool $success): void
    {
        $profile = $user->playerProfile()->with('currentSector.controllingFaction')->first();

        $faction = $profile?->currentSector?->controllingFaction;

        if ($faction === null || ! $faction->is_active) {
            return;
        }

        $this->factionReputationService->ensureInitialized($user);

        $delta = $success
            ? (int) config('galactic.diplomacy.mission_success_reputation', 8)
            : (int) config('galactic.diplomacy.mission_failure_reputation', -5);

        $this->factionReputationService->adjust(
            $user,
            $faction,
            $delta,
            $success ? 'Mission praised locally' : 'Mission setback noted',
            $success
                ? sprintf('Success in %s territory improved standing with %s by %+d.', $profile->currentSector->name, $faction->name, $delta)
                : sprintf('Failure in %s territory lowered standing with %s by %+d.', $profile->currentSector->name, $faction->name, $delta),
        );
    }

    private function successChancePercent(MissionRiskLevel $riskLevel, User $user): int
    {
        $base = match ($riskLevel) {
            MissionRiskLevel::Low => 85,
            MissionRiskLevel::Medium => 65,
            MissionRiskLevel::High => 45,
        };

        $modified = $base + $this->worldEventEffectService->missionSuccessDelta($user);

        return max(5, min(95, $modified));
    }

    private function completeSuccessfully(User $user, MissionRun $missionRun, Mission $mission): void
    {
        /** @var PlayerResource $resources */
        $resources = PlayerResource::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrFail();

        /** @var PlayerProfile $profile */
        $profile = PlayerProfile::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrFail();

        $rewards = GameBalance::scaledMissionRewards($mission, $profile->level);

        $this->resourceLedgerService->credit($user, GameRound::active(), $rewards);

        $missionRun->update([
            'status' => MissionRunStatus::Completed,
            'outcome' => MissionRunOutcome::Success,
            'reward_credits' => $rewards[ResourceMap::ELECTRICITY] ?? 0,
            'reward_iron' => $rewards[ResourceMap::IRON] ?? 0,
            'reward_crystal' => $rewards[ResourceMap::IRIDIUM] ?? 0,
            'reward_gas' => $rewards[ResourceMap::GAS] ?? 0,
        ]);

        $cooldownMinutes = (int) GalacticSettings::get('missions.post_resolve_cooldown_minutes', 3);
        $profile->update([
            'mission_available_at' => now()->addMinutes($cooldownMinutes),
        ]);

        EventLog::query()->create([
            'user_id' => $user->id,
            'category' => 'mission',
            'title' => 'Mission completed',
            'body' => sprintf(
                '%s succeeded. Rewards: %s.',
                $mission->title,
                $this->formatMissionRewardSummary($rewards),
            ),
            'happened_at' => now(),
        ]);
    }

    private function markFailed(User $user, MissionRun $missionRun, Mission $mission): void
    {
        /** @var PlayerResource|null $resources */
        $resources = PlayerResource::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        $penalty = min(50, (int) floor($mission->reward_credits * 0.1));

        if ($resources !== null && $penalty > 0) {
            try {
                $this->resourceLedgerService->deduct(
                    $user,
                    GameRound::active(),
                    [ResourceMap::ELECTRICITY => $penalty],
                );
            } catch (\App\Exceptions\InsufficientResourcesException) {
                // partial penalty not applied
            }
        }

        $missionRun->update([
            'status' => MissionRunStatus::Failed,
            'outcome' => MissionRunOutcome::Failure,
            'reward_credits' => 0,
            'reward_iron' => 0,
            'reward_crystal' => 0,
            'reward_gas' => 0,
        ]);

        EventLog::query()->create([
            'user_id' => $user->id,
            'category' => 'mission',
            'title' => 'Mission failed',
            'body' => sprintf(
                '%s did not return intact. No rewards were granted.',
                $mission->title,
            ),
            'happened_at' => now(),
        ]);

        $cooldownMinutes = (int) GalacticSettings::get('missions.post_resolve_cooldown_minutes', 3);
        PlayerProfile::query()
            ->where('user_id', $user->id)
            ->update(['mission_available_at' => now()->addMinutes($cooldownMinutes)]);
    }

    /**
     * @param  array<string, int>  $rewards
     */
    private function formatMissionRewardSummary(array $rewards): string
    {
        $parts = [];
        foreach (ResourceMap::nonZeroAmounts($rewards) as $key => $amount) {
            $parts[] = number_format($amount).' '.ResourceMap::label($key);
        }

        return $parts !== [] ? implode(', ', $parts) : __('none');
    }
}
