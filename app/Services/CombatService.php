<?php

namespace App\Services;

use App\Enums\EncounterOutcome;
use App\Enums\EncounterRunStatus;
use App\Enums\ShipStatus;
use App\Models\Encounter;
use App\Models\EncounterRun;
use App\Models\EventLog;
use App\Models\PlayerProfile;
use App\Models\PlayerResource;
use App\Models\GameRound;
use App\Models\Ship;
use App\Services\Season\SeasonalAssetScoreService;
use App\Models\User;
use App\Support\CombatPower;
use App\Support\GalacticSettings;
use App\Support\ResourceMap;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CombatService
{
    /**
     * @throws ValidationException
     */
    public function engage(User $user, Encounter $encounter): EncounterRun
    {
        if (! $encounter->is_active) {
            throw ValidationException::withMessages([
                'combat' => __('This encounter is not available.'),
            ]);
        }

        $profile = $user->playerProfile()->with('currentSector')->firstOrFail();

        if ($profile->combat_available_at !== null && $profile->combat_available_at->isFuture()) {
            throw ValidationException::withMessages([
                'combat' => __('Combat systems cooling down until :time UTC.', [
                    'time' => $profile->combat_available_at->format('H:i'),
                ]),
            ]);
        }

        if ($user->missionRuns()->where('status', \App\Enums\MissionRunStatus::Active)->exists()) {
            throw ValidationException::withMessages([
                'combat' => __('Stand down active missions before engaging hostiles.'),
            ]);
        }

        $fleetPower = CombatPower::fleetPower($user);

        if ($fleetPower < (int) GalacticSettings::get('combat.min_fleet_power', 40)) {
            throw ValidationException::withMessages([
                'combat' => __('No combat-ready ships in fleet. Repair damaged vessels first.'),
            ]);
        }

        return DB::transaction(function () use ($user, $encounter, $profile, $fleetPower): EncounterRun {
            /** @var PlayerProfile $lockedProfile */
            $lockedProfile = PlayerProfile::query()
                ->whereKey($profile->id)
                ->lockForUpdate()
                ->firstOrFail();

            $sectorDanger = $lockedProfile->currentSector?->danger_level;
            $sectorMultiplier = CombatPower::sectorDangerMultiplier($sectorDanger);
            $encounterMultiplier = CombatPower::encounterDangerMultiplier($encounter->danger_level);

            $varianceMin = (float) GalacticSettings::get('combat.variance_min', 0.88);
            $varianceMax = (float) GalacticSettings::get('combat.variance_max', 1.12);

            $playerRoll = $fleetPower * (random_int(
                (int) ($varianceMin * 100),
                (int) ($varianceMax * 100)
            ) / 100);

            $enemyPower = (int) round(
                $encounter->enemy_power_base
                * $encounterMultiplier
                * $sectorMultiplier
                * (random_int(90, 110) / 100)
            );

            $enemyRoll = $enemyPower * (random_int(
                (int) ($varianceMin * 100),
                (int) ($varianceMax * 100)
            ) / 100);

            $outcome = $this->determineOutcome($playerRoll, $enemyRoll);
            $rewards = $this->rewardsForOutcome($encounter, $outcome);
            $summary = $this->buildSummary($encounter, $outcome, (int) $playerRoll, $enemyPower);

            $now = now();
            $run = EncounterRun::query()->create([
                'user_id' => $user->id,
                'encounter_id' => $encounter->id,
                'sector_id' => $lockedProfile->current_sector_id,
                'status' => EncounterRunStatus::Resolved,
                'outcome' => $outcome,
                'player_power' => (int) $playerRoll,
                'enemy_power' => $enemyPower,
                'reward_credits' => $rewards['credits'],
                'reward_iron' => $rewards['iron'],
                'reward_crystal' => $rewards['crystal'],
                'reward_gas' => $rewards['gas'],
                'summary' => $summary,
                'started_at' => $now,
                'resolved_at' => $now,
            ]);

            $this->applyRewards($user, $rewards, $encounter, $outcome);
            $this->applyShipDamage($user, $outcome);
            $this->applyPenalty($user, $encounter, $outcome);

            $cooldown = (int) GalacticSettings::get('combat.cooldown_minutes', 8);
            $lockedProfile->update(['combat_available_at' => now()->addMinutes($cooldown)]);

            EventLog::query()->create([
                'user_id' => $user->id,
                'category' => 'combat',
                'title' => 'Hostile contact',
                'body' => sprintf('%s engaged near %s.', $encounter->title, $lockedProfile->currentSector?->name ?? __('deep space')),
                'happened_at' => $now,
            ]);

            EventLog::query()->create([
                'user_id' => $user->id,
                'category' => 'combat',
                'title' => 'Battle resolved',
                'body' => $summary,
                'happened_at' => $now,
            ]);

            return $run;
        });
    }

    private function determineOutcome(float $playerRoll, float $enemyRoll): EncounterOutcome
    {
        if ($playerRoll >= $enemyRoll * (float) GalacticSettings::get('combat.victory_ratio', 1.08)) {
            return EncounterOutcome::Victory;
        }

        if ($playerRoll >= $enemyRoll * (float) GalacticSettings::get('combat.escape_ratio', 0.82)) {
            return EncounterOutcome::NarrowEscape;
        }

        return EncounterOutcome::Defeat;
    }

    /**
     * @return array{credits: int, iron: int, crystal: int, gas: int}
     */
    private function rewardsForOutcome(Encounter $encounter, EncounterOutcome $outcome): array
    {
        $base = [
            'credits' => $encounter->reward_credits,
            'iron' => $encounter->reward_iron,
            'crystal' => $encounter->reward_crystal,
            'gas' => $encounter->reward_gas,
        ];

        return ResourceMap::normalizeAmounts(match ($outcome) {
            EncounterOutcome::Victory => $base,
            EncounterOutcome::NarrowEscape => [
                'credits' => (int) round($base['credits'] * 0.5),
                'iron' => (int) round($base['iron'] * 0.5),
                'crystal' => (int) round($base['crystal'] * 0.5),
                'gas' => (int) round($base['gas'] * 0.5),
            ],
            EncounterOutcome::Defeat => [],
        });
    }

    /**
     * @param  array<string, int>  $rewards
     */
    private function applyRewards(User $user, array $rewards, Encounter $encounter, EncounterOutcome $outcome): void
    {
        if ($outcome === EncounterOutcome::Defeat || ResourceMap::nonZeroAmounts($rewards) === []) {
            return;
        }

        /** @var PlayerResource $resources */
        $resources = PlayerResource::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrFail();

        foreach (ResourceMap::fieldMap() as $key => $field) {
            $grant = $rewards[$key] ?? 0;
            if ($grant > 0) {
                $resources->{$field} = (int) $resources->{$field} + $grant;
            }
        }

        $resources->save();
    }

    private function applyPenalty(User $user, Encounter $encounter, EncounterOutcome $outcome): void
    {
        if ($outcome !== EncounterOutcome::Defeat) {
            return;
        }

        $penalty = (int) $encounter->penalty_credits;

        if ($penalty <= 0) {
            return;
        }

        /** @var PlayerResource $resources */
        $resources = PlayerResource::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrFail();

        $field = ResourceMap::ELECTRICITY;
        $deduction = min($penalty, (int) $resources->{$field});
        if ($deduction > 0) {
            $resources->{$field} = (int) $resources->{$field} - $deduction;
            $resources->save();
        }
    }

    private function applyShipDamage(User $user, EncounterOutcome $outcome): void
    {
        /** @var Collection<int, Ship> $ships */
        $ships = CombatPower::combatReadyShips($user);

        if ($ships->isEmpty()) {
            return;
        }

        $damagePercent = match ($outcome) {
            EncounterOutcome::Victory => (int) GalacticSettings::get('combat.damage_victory_percent', 8),
            EncounterOutcome::NarrowEscape => (int) GalacticSettings::get('combat.damage_escape_percent', 22),
            EncounterOutcome::Defeat => (int) GalacticSettings::get('combat.damage_defeat_percent', 35),
        };

        $hitCount = match ($outcome) {
            EncounterOutcome::Victory => 1,
            EncounterOutcome::NarrowEscape => min(2, $ships->count()),
            EncounterOutcome::Defeat => min(2, $ships->count()),
        };

        if ($ships->count() === 1) {
            $shipsToHit = collect([$ships->first()]);
        } else {
            $picked = $ships->random($hitCount);
            $shipsToHit = $picked instanceof Ship ? collect([$picked]) : collect($picked);
        }

        foreach ($shipsToHit as $ship) {
            $this->damageShip($ship, $damagePercent, $user);
        }
    }

    private function damageShip(Ship $ship, int $damagePercent, User $user): void
    {
        $ship->refresh();
        $max = $ship->fullHealth();
        $loss = (int) max(1, round($max * ($damagePercent / 100)));
        $newHealth = max(0, $ship->health - $loss);

        if ($newHealth <= 0) {
            $round = GameRound::active();
            if ($round !== null) {
                app(SeasonalAssetScoreService::class)->applyShipDestroyed($user, $round, $ship, 'combat_encounter');
            }
            $ship->delete();

            return;
        }

        $status = $newHealth <= (int) ($max * 0.25) || $newHealth < 20
            ? ShipStatus::Damaged
            : $ship->status;

        $ship->update([
            'health' => $newHealth,
            'status' => $status,
        ]);
    }

    private function buildSummary(Encounter $encounter, EncounterOutcome $outcome, int $playerRoll, int $enemyPower): string
    {
        return sprintf(
            '%s — %s. Fleet strength %d vs hostile estimate %d.',
            $encounter->title,
            match ($outcome) {
                EncounterOutcome::Victory => __('Victory'),
                EncounterOutcome::NarrowEscape => __('Narrow escape'),
                EncounterOutcome::Defeat => __('Defeat'),
            },
            $playerRoll,
            $enemyPower,
        );
    }
}
