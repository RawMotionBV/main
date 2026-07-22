<?php

namespace App\Services\War;

use App\Enums\BattleParticipantRole;
use App\Enums\BattleStatus;
use App\Models\AllianceMember;
use App\Models\Battle;
use App\Models\BattleParticipant;
use App\Models\FleetStrike;
use App\Models\GameRound;
use App\Models\User;
use App\Enums\FleetStrikeStatus;
use App\Services\Combat\CombatNotificationService;
use App\Support\CombatPower;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class BattleService
{
    public function __construct(
        private readonly BattlePowerCalculator $powerCalculator,
        private readonly BattleResolutionService $resolutionService,
        private readonly CombatNotificationService $combatNotifications,
    ) {}

    /**
     * @throws ValidationException
     */
    public function createAttack(User $attacker, User $defender, GameRound $round): Battle
    {
        if ($attacker->id === $defender->id) {
            throw ValidationException::withMessages(['battle' => __('You cannot attack yourself.')]);
        }

        $this->assertFleetReady($attacker);

        return DB::transaction(function () use ($attacker, $defender, $round): Battle {
            $battle = Battle::query()->create([
                'game_round_id' => $round->id,
                'primary_defender_user_id' => $defender->id,
                'created_by_user_id' => $attacker->id,
                'status' => BattleStatus::Pending,
            ]);

            BattleParticipant::query()->create([
                'battle_id' => $battle->id,
                'user_id' => $attacker->id,
                'role' => BattleParticipantRole::PrimaryAttacker,
                'effective_power' => $this->powerCalculator->attackPower($attacker),
            ]);

            BattleParticipant::query()->create([
                'battle_id' => $battle->id,
                'user_id' => $defender->id,
                'role' => BattleParticipantRole::PrimaryDefender,
                'effective_power' => $this->powerCalculator->defensePower($defender),
            ]);

            $battle = $battle->load('participants.user');
            $this->combatNotifications->notifyUnderAttack($battle);

            return $battle;
        });
    }

    /**
     * Opens a pending war battle when a fleet strike completes transit.
     *
     * @throws ValidationException
     */
    public function createAttackFromFleetStrike(FleetStrike $strike): Battle
    {
        $attacker = $strike->user;
        $defender = $strike->targetUser;
        $round = GameRound::query()->findOrFail($strike->game_round_id);

        if ($attacker === null || $defender === null) {
            throw ValidationException::withMessages(['battle' => __('Strike participants missing.')]);
        }

        if ($attacker->id === $defender->id) {
            throw ValidationException::withMessages(['battle' => __('You cannot attack yourself.')]);
        }

        if ($strike->battle_id !== null) {
            return Battle::query()->findOrFail($strike->battle_id);
        }

        $attackerPower = $this->powerCalculator->attackPowerFromSnapshot(
            $attacker,
            (int) $strike->attack_power_snapshot,
        );

        return DB::transaction(function () use ($attacker, $defender, $round, $strike, $attackerPower): Battle {
            $battle = Battle::query()->create([
                'game_round_id' => $round->id,
                'primary_defender_user_id' => $defender->id,
                'created_by_user_id' => $attacker->id,
                'status' => BattleStatus::Pending,
            ]);

            BattleParticipant::query()->create([
                'battle_id' => $battle->id,
                'user_id' => $attacker->id,
                'role' => BattleParticipantRole::PrimaryAttacker,
                'effective_power' => $attackerPower,
            ]);

            BattleParticipant::query()->create([
                'battle_id' => $battle->id,
                'user_id' => $defender->id,
                'role' => BattleParticipantRole::PrimaryDefender,
                'effective_power' => $this->powerCalculator->defensePower($defender),
            ]);

            $strike->update([
                'battle_id' => $battle->id,
                'status' => FleetStrikeStatus::EngagementReady,
            ]);

            $battle = $battle->load('participants.user');
            $this->combatNotifications->notifyUnderAttack($battle);

            return $battle;
        });
    }

    /**
     * @throws ValidationException
     */
    public function joinAttack(Battle $battle, User $user): Battle
    {
        $this->assertPending($battle);
        $this->assertFleetReady($user);

        if ($battle->participants()->where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['battle' => __('Already in this battle.')]);
        }

        if ($battle->primary_defender_user_id === $user->id) {
            throw ValidationException::withMessages(['battle' => __('Defender cannot join the attack wing.')]);
        }

        BattleParticipant::query()->create([
            'battle_id' => $battle->id,
            'user_id' => $user->id,
            'role' => BattleParticipantRole::CoAttacker,
            'effective_power' => $this->powerCalculator->attackPower($user),
        ]);

        $battle = $battle->fresh(['participants.user']);
        $this->combatNotifications->notifyCoAttackJoined($battle, $user);

        return $battle;
    }

    /**
     * @throws ValidationException
     */
    public function joinDefense(Battle $battle, User $supporter): Battle
    {
        $this->assertPending($battle);
        $this->assertFleetReady($supporter);

        $defenderId = $battle->primary_defender_user_id;
        if ($supporter->id === $defenderId) {
            throw ValidationException::withMessages(['battle' => __('Primary defender is already assigned.')]);
        }

        if ($battle->participants()->where('user_id', $supporter->id)->exists()) {
            throw ValidationException::withMessages(['battle' => __('Already in this battle.')]);
        }

        if (! $this->shareAlliance($supporter->id, $defenderId)) {
            throw ValidationException::withMessages([
                'battle' => __('Only allies of the defender may provide support.'),
            ]);
        }

        BattleParticipant::query()->create([
            'battle_id' => $battle->id,
            'user_id' => $supporter->id,
            'role' => BattleParticipantRole::SupportDefender,
            'effective_power' => $this->powerCalculator->defensePower($supporter),
        ]);

        $battle = $battle->fresh(['participants.user']);
        $this->combatNotifications->notifySupportDefenseJoined($battle, $supporter);

        return $battle;
    }

    /**
     * @throws ValidationException
     */
    public function launch(Battle $battle, User $actor): Battle
    {
        $this->assertPending($battle);

        $isPrimary = $battle->participants()
            ->where('user_id', $actor->id)
            ->where('role', BattleParticipantRole::PrimaryAttacker)
            ->exists();

        if (! $isPrimary && $battle->created_by_user_id !== $actor->id) {
            throw ValidationException::withMessages([
                'battle' => __('Only the primary attacker may launch.'),
            ]);
        }

        return $this->resolutionService->resolve($battle);
    }

    private function shareAlliance(int $userA, int $userB): bool
    {
        $allianceA = AllianceMember::query()->where('user_id', $userA)->whereNull('left_at')->value('alliance_id');
        $allianceB = AllianceMember::query()->where('user_id', $userB)->whereNull('left_at')->value('alliance_id');

        return $allianceA !== null && $allianceA === $allianceB;
    }

    /**
     * @throws ValidationException
     */
    private function assertPending(Battle $battle): void
    {
        if (! $battle->isPending()) {
            throw ValidationException::withMessages(['battle' => __('This battle is already resolved.')]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function assertFleetReady(User $user): void
    {
        $power = CombatPower::fleetPower($user);
        $min = (int) config('galactic.war.battle.min_fleet_power', 30);

        if ($power < $min) {
            throw ValidationException::withMessages([
                'battle' => __('Insufficient combat-ready fleet power for war (min :min).', ['min' => $min]),
            ]);
        }
    }
}
