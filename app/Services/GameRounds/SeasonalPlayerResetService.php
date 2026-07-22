<?php

namespace App\Services\GameRounds;

use App\Enums\MissionRunStatus;
use App\Enums\TimedQueueStatus;
use App\Enums\TimedQueueType;
use App\Models\FleetSupportMission;
use App\Models\Fleet;
use App\Models\FleetStrike;
use App\Models\GameRound;
use App\Models\MissionRun;
use App\Models\PlanetBuilding;
use App\Models\PlanetBuildingSlot;
use App\Models\PlayerFactionReputation;
use App\Models\PlayerResearch;
use App\Models\PlayerSeasonUnlock;
use App\Models\RoundPlanetAssignment;
use App\Models\SeasonResetAudit;
use App\Models\Sector;
use App\Models\Ship;
use App\Models\TimedQueueItem;
use App\Models\User;
use App\Services\PlayerSetupService;
use Illuminate\Support\Facades\DB;

/**
 * Resets seasonal player state for rollover. Preserves accounts, definitions, and per-round score history.
 */
final class SeasonalPlayerResetService
{
    /**
     * @return array<string, int>
     */
    public function resetAllPlayers(?GameRound $archivedRound = null): array
    {
        $starter = PlayerSetupService::starterResources();
        $startingSectorId = Sector::query()->where('is_starting_sector', true)->where('is_active', true)->value('id');

        $counts = [
            'players_reset' => 0,
            'resources_reset' => 0,
            'mission_runs_removed' => 0,
            'ships_reset' => 0,
            'research_cleared' => 0,
            'season_unlocks_cleared' => 0,
            'queues_cancelled' => 0,
            'planet_assignments_cleared' => 0,
            'buildings_cleared' => 0,
            'faction_rep_reset' => 0,
        ];

        if ($archivedRound !== null) {
            $counts['research_cleared'] = PlayerResearch::query()->delete();
            $counts['season_unlocks_cleared'] = PlayerSeasonUnlock::query()->delete();

            $assignmentIds = RoundPlanetAssignment::query()
                ->where('game_round_id', $archivedRound->id)
                ->pluck('id');

            $counts['buildings_cleared'] = PlanetBuilding::query()->whereIn('round_planet_assignment_id', $assignmentIds)->delete();
            PlanetBuildingSlot::query()->whereIn('round_planet_assignment_id', $assignmentIds)->delete();
            $counts['planet_assignments_cleared'] = RoundPlanetAssignment::query()->where('game_round_id', $archivedRound->id)->delete();

            $counts['queues_cancelled'] = TimedQueueItem::query()
                ->whereIn('status', [TimedQueueStatus::Queued->value, TimedQueueStatus::Active->value])
                ->update(['status' => TimedQueueStatus::Cancelled->value]);

            $counts['research_cleared'] += TimedQueueItem::query()
                ->where('queue_type', TimedQueueType::Research)
                ->where('game_round_id', $archivedRound->id)
                ->delete();

            TimedQueueItem::query()
                ->where('queue_type', TimedQueueType::Building)
                ->where('game_round_id', $archivedRound->id)
                ->delete();

            TimedQueueItem::query()
                ->where('queue_type', TimedQueueType::Shipyard)
                ->where('game_round_id', $archivedRound->id)
                ->delete();
        }

        User::query()
            ->whereHas('playerProfile')
            ->with(['playerProfile', 'playerResource', 'ships'])
            ->chunkById(50, function ($users) use ($starter, $startingSectorId, &$counts): void {
                foreach ($users as $user) {
                    DB::transaction(function () use ($user, $starter, $startingSectorId, &$counts): void {
                        $removed = MissionRun::query()
                            ->where('user_id', $user->id)
                            ->whereIn('status', [MissionRunStatus::Active, MissionRunStatus::Pending])
                            ->delete();
                        $counts['mission_runs_removed'] += $removed;

                        $resource = $user->playerResource;
                        if ($resource) {
                            $resource->update($starter);
                            $counts['resources_reset']++;
                        }

                        $profile = $user->playerProfile;
                        if ($profile) {
                            $profile->update([
                                'level' => 1,
                                'experience' => 0,
                                'current_day' => 1,
                                'successful_missions_since_day' => 0,
                                'mining_available_at' => null,
                                'mission_available_at' => null,
                                'travel_available_at' => null,
                                'diplomacy_available_at' => null,
                                'combat_available_at' => null,
                                'daily_reward_streak' => 0,
                                'daily_reward_cycle_index' => 0,
                                'current_sector_id' => $startingSectorId ?? $profile->current_sector_id,
                            ]);
                            $counts['players_reset']++;
                        }

                        Ship::query()->where('user_id', $user->id)->delete();
                        FleetStrike::query()->where('user_id', $user->id)->delete();
                        FleetSupportMission::query()->where('user_id', $user->id)->delete();
                        Fleet::query()->where('user_id', $user->id)->delete();
                        foreach (PlayerSetupService::STARTER_SHIPS as $ship) {
                            Ship::query()->create([
                                'user_id' => $user->id,
                                'game_round_id' => GameRound::active()?->id,
                                ...$ship,
                                'repair_cost_credits' => config(
                                    'galactic.starter_ship_repairs.'.$ship['ship_class'],
                                    $ship['repair_cost_credits'],
                                ),
                            ]);
                        }
                        $counts['ships_reset']++;

                        $repReset = PlayerFactionReputation::query()->where('user_id', $user->id)->update(['reputation' => 0]);
                        $counts['faction_rep_reset'] += $repReset;
                    });
                }
            });

        if ($archivedRound !== null) {
            SeasonResetAudit::query()->create([
                'game_round_id' => $archivedRound->id,
                'triggered_by_user_id' => null,
                'counts' => $counts,
                'executed_at' => now(),
            ]);
        }

        return $counts;
    }
}
