<?php

namespace App\Services\War;

use App\Enums\BattleParticipantRole;
use App\Enums\BattleStatus;
use App\Enums\BattleWinnerSide;
use App\Enums\FleetStrikeCombatOutcome;
use App\Models\Battle;
use App\Models\BattleParticipant;
use App\Models\GameRound;
use App\Support\GalacticSettings;
use Illuminate\Support\Facades\DB;

final class BattleResolutionService
{
    public function __construct(
        private readonly BattlePowerCalculator $powerCalculator,
        private readonly PlayerRoundScoreService $scoreService,
        private readonly BattleLogRecorder $logRecorder,
    ) {}

    public function resolve(Battle $battle): Battle
    {
        return DB::transaction(function () use ($battle): Battle {
            /** @var Battle $locked */
            $locked = Battle::query()->whereKey($battle->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== BattleStatus::Pending) {
                return $locked;
            }

            $participants = BattleParticipant::query()
                ->where('battle_id', $locked->id)
                ->with('user')
                ->get();

            $attackerPower = 0;
            $defenderPower = 0;

            foreach ($participants as $participant) {
                $freshPower = match ($participant->role) {
                    BattleParticipantRole::PrimaryAttacker,
                    BattleParticipantRole::CoAttacker => $this->powerCalculator->attackPower($participant->user),
                    BattleParticipantRole::PrimaryDefender,
                    BattleParticipantRole::SupportDefender => $this->powerCalculator->defensePower($participant->user),
                };

                $participant->update(['effective_power' => $freshPower]);

                if (in_array($participant->role, [BattleParticipantRole::PrimaryAttacker, BattleParticipantRole::CoAttacker], true)) {
                    $attackerPower += $freshPower;
                } else {
                    $defenderPower += $freshPower;
                }
            }

            $attackerRoll = $this->rollPower($attackerPower);
            $defenderRoll = $this->rollPower($defenderPower);

            $ratio = (float) config('galactic.war.battle.victory_ratio', 1.02);
            $attackersWin = $attackerRoll >= $defenderRoll * $ratio;
            $winner = $attackersWin ? BattleWinnerSide::Attackers : BattleWinnerSide::Defenders;

            $note = sprintf(
                'Attackers %d (roll %d) vs defenders %d (roll %d). Winner: %s.',
                $attackerPower,
                $attackerRoll,
                $defenderPower,
                $defenderRoll,
                $winner->value
            );

            $now = now();
            $locked->update([
                'status' => BattleStatus::Resolved,
                'winner_side' => $winner,
                'attacker_power' => $attackerPower,
                'defender_power' => $defenderPower,
                'resolution_note' => $note,
                'launched_at' => $now,
                'resolved_at' => $now,
            ]);

            $round = GameRound::query()->findOrFail($locked->game_round_id);
            $this->applyBattleScoring($participants, $winner, $round, $locked->id);

            $this->logRecorder->recordFromResolution(
                $locked->fresh(),
                $participants,
                $attackerPower,
                $defenderPower,
                $attackerRoll,
                $defenderRoll,
                $winner,
            );

            return $locked->fresh(['participants.user', 'battleLog']);
        });
    }

    /**
     * Resolves a pending battle created by a fleet strike using precomputed combat math.
     *
     * @param  array<string, mixed>  $strikePayload
     */
    public function resolveFleetStrike(
        Battle $battle,
        int $attackerPower,
        int $defenderPower,
        int $attackerRoll,
        int $defenderRoll,
        FleetStrikeCombatOutcome $outcome,
        array $strikePayload,
    ): Battle {
        /** @var Battle $locked */
        $locked = Battle::query()->whereKey($battle->id)->lockForUpdate()->firstOrFail();

        if ($locked->status !== BattleStatus::Pending) {
            return $locked;
        }

        $participants = BattleParticipant::query()
            ->where('battle_id', $locked->id)
            ->with('user')
            ->get();

        foreach ($participants as $participant) {
            $power = in_array($participant->role, [
                BattleParticipantRole::PrimaryAttacker,
                BattleParticipantRole::CoAttacker,
            ], true) ? $attackerPower : $defenderPower;
            $participant->update(['effective_power' => $power]);
        }

        $winner = $outcome->toWinnerSide();
        $summaryKey = match ($outcome) {
            FleetStrikeCombatOutcome::Win => 'attackers_win',
            FleetStrikeCombatOutcome::Loss => 'defenders_win',
            FleetStrikeCombatOutcome::Draw => 'draw',
            FleetStrikeCombatOutcome::Retreat => 'retreat',
        };

        $note = sprintf(
            'Fleet strike — attackers %d (roll %d) vs defenders %d (roll %d). Outcome: %s.',
            $attackerPower,
            $attackerRoll,
            $defenderPower,
            $defenderRoll,
            $outcome->value,
        );

        $now = now();
        $locked->update([
            'status' => BattleStatus::Resolved,
            'winner_side' => $winner,
            'attacker_power' => $attackerPower,
            'defender_power' => $defenderPower,
            'resolution_note' => $note,
            'launched_at' => $now,
            'resolved_at' => $now,
            'balance_snapshot' => array_merge($locked->balance_snapshot ?? [], [
                'fleet_strike' => $strikePayload,
                'balance_settings' => $strikePayload['balance_settings'] ?? [],
            ]),
        ]);

        $round = GameRound::query()->findOrFail($locked->game_round_id);

        if ($winner !== null) {
            $this->applyBattleScoring($participants, $winner, $round, $locked->id);
        }

        $this->logRecorder->recordFromResolution(
            $locked->fresh(),
            $participants,
            $attackerPower,
            $defenderPower,
            $attackerRoll,
            $defenderRoll,
            $winner ?? BattleWinnerSide::Defenders,
            $summaryKey,
            $strikePayload,
        );

        return $locked->fresh(['participants.user', 'battleLog']);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, BattleParticipant>  $participants
     */
    private function applyBattleScoring($participants, BattleWinnerSide $winner, GameRound $round, int $battleId): void
    {
        $winPrimary = (int) GalacticSettings::get('war.battle.win_points', 50);
        $lossPrimary = (int) GalacticSettings::get('war.battle.loss_points', -15);
        $winSupport = (int) GalacticSettings::get('war.battle.support_win_points', 25);
        $lossSupport = (int) GalacticSettings::get('war.battle.support_loss_points', -8);

        foreach ($participants as $participant) {
            $isAttacker = in_array($participant->role, [
                BattleParticipantRole::PrimaryAttacker,
                BattleParticipantRole::CoAttacker,
            ], true);

            $attackersWon = $winner === BattleWinnerSide::Attackers;
            $won = $isAttacker ? $attackersWon : ! $attackersWon;

            $delta = match ($participant->role) {
                BattleParticipantRole::PrimaryAttacker,
                BattleParticipantRole::PrimaryDefender,
                BattleParticipantRole::CoAttacker => $won ? $winPrimary : $lossPrimary,
                BattleParticipantRole::SupportDefender => $won ? $winSupport : $lossSupport,
            };

            $this->scoreService->applyDelta(
                $participant->user,
                $round,
                $delta,
                'battle_'.$winner->value,
                ['battle_id' => $battleId, 'role' => $participant->role->value, 'won' => $won],
            );
        }
    }

    private function rollPower(int $basePower): int
    {
        if ((bool) GalacticSettings::get('war.battle.deterministic', false)) {
            return $basePower;
        }

        $min = (float) GalacticSettings::get('war.battle.variance_min', 0.95);
        $max = (float) GalacticSettings::get('war.battle.variance_max', 1.05);
        $factor = random_int((int) ($min * 100), (int) ($max * 100)) / 100;

        return (int) round($basePower * $factor);
    }
}
