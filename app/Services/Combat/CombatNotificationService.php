<?php

namespace App\Services\Combat;

use App\Enums\BattleParticipantRole;
use App\Enums\CombatAlertType;
use App\Models\Battle;
use App\Models\BattleLog;
use App\Models\BattleLogParticipant;
use App\Models\BattleParticipant;
use App\Models\CombatUrgentAlert;
use App\Models\PlayerMessage;
use App\Models\User;
use App\Services\War\BattleReportBuilder;
use Illuminate\Support\Collection;

final class CombatNotificationService
{
    public const BATTLE_INBOX_CATEGORY = 'battle_report';

    public function __construct(
        private readonly BattleReportBuilder $reportBuilder,
    ) {}

    public function notifyUnderAttack(Battle $battle): void
    {
        $defender = User::query()->find($battle->primary_defender_user_id);
        if ($defender === null) {
            return;
        }

        $message = $this->upsertBattleMessage(
            $defender,
            $battle,
            null,
            CombatAlertType::UnderAttack,
            __('Incoming attack — battle #:id', ['id' => $battle->id]),
            __('An enemy strike is staged against your command. Review fleet readiness and rally allies before launch.'),
            urgent: true,
        );

        CombatUrgentAlert::query()->updateOrCreate(
            [
                'user_id' => $defender->id,
                'battle_id' => $battle->id,
                'combat_alert_type' => CombatAlertType::UnderAttack->value,
            ],
            [
                'player_message_id' => $message->id,
                'dismissed_at' => null,
            ],
        );
    }

    public function notifyCoAttackJoined(Battle $battle, User $joiner): void
    {
        foreach ($this->attackersExcept($battle, $joiner) as $recipient) {
            $this->upsertBattleMessage(
                $recipient,
                $battle,
                null,
                CombatAlertType::CoAttackJoined,
                __(':name joined your attack', ['name' => $joiner->name]),
                __(':name reinforced the attack wing on battle #:id.', ['name' => $joiner->name, 'id' => $battle->id]),
            );
        }
    }

    public function notifySupportDefenseJoined(Battle $battle, User $supporter): void
    {
        foreach ($this->defendersExcept($battle, $supporter) as $recipient) {
            $this->upsertBattleMessage(
                $recipient,
                $battle,
                null,
                CombatAlertType::SupportDefenseJoined,
                __(':name joined your defense', ['name' => $supporter->name]),
                __(':name is providing defensive support on battle #:id.', ['name' => $supporter->name, 'id' => $battle->id]),
            );
        }
    }

    public function dispatchForBattle(BattleLog $log): void
    {
        $log->loadMissing(['participants.user', 'battle']);
        $summary = $this->reportBuilder->summaryBody($log);

        foreach ($log->participants as $participant) {
            $alertType = $this->resolvedAlertTypeForRole($participant->role);

            $this->upsertBattleMessage(
                $participant->user,
                $log->battle,
                $log,
                $alertType,
                __('Battle report #:id', ['id' => $log->battle_id]),
                $summary."\n\n".__('View full report: :url', ['url' => route('battles.show', $log->battle_id)]),
            );
        }

        CombatUrgentAlert::query()
            ->where('battle_id', $log->battle_id)
            ->where('combat_alert_type', CombatAlertType::UnderAttack->value)
            ->whereNull('dismissed_at')
            ->update(['dismissed_at' => now()]);
    }

    public function markBattleReportsReadForUser(User $user, int $battleId): void
    {
        PlayerMessage::query()
            ->where('user_id', $user->id)
            ->where('battle_id', $battleId)
            ->where('category', self::BATTLE_INBOX_CATEGORY)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function markAllBattleReportsRead(User $user): int
    {
        return PlayerMessage::query()
            ->where('user_id', $user->id)
            ->where('category', self::BATTLE_INBOX_CATEGORY)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function unreadBattleCount(User $user): int
    {
        return PlayerMessage::query()
            ->where('user_id', $user->id)
            ->where('category', self::BATTLE_INBOX_CATEGORY)
            ->whereNull('read_at')
            ->count();
    }

    public function latestUrgentUnderAttackAlert(User $user): ?CombatUrgentAlert
    {
        return CombatUrgentAlert::query()
            ->where('user_id', $user->id)
            ->where('combat_alert_type', CombatAlertType::UnderAttack)
            ->whereNull('dismissed_at')
            ->whereHas('playerMessage', fn ($q) => $q->whereNull('read_at'))
            ->latest('id')
            ->with(['battle.primaryDefender', 'playerMessage'])
            ->first();
    }

    public function dismissUrgentAlert(CombatUrgentAlert $alert): void
    {
        $alert->update(['dismissed_at' => now()]);
    }

  /**
     * @return Collection<int, User>
     */
    private function attackersExcept(Battle $battle, User $except): Collection
    {
        return $battle->participants()
            ->whereIn('role', [BattleParticipantRole::PrimaryAttacker, BattleParticipantRole::CoAttacker])
            ->where('user_id', '!=', $except->id)
            ->with('user')
            ->get()
            ->pluck('user');
    }

    /**
     * @return Collection<int, User>
     */
    private function defendersExcept(Battle $battle, User $except): Collection
    {
        return $battle->participants()
            ->whereIn('role', [BattleParticipantRole::PrimaryDefender, BattleParticipantRole::SupportDefender])
            ->where('user_id', '!=', $except->id)
            ->with('user')
            ->get()
            ->pluck('user');
    }

    private function resolvedAlertTypeForRole(BattleParticipantRole $role): CombatAlertType
    {
        return match ($role) {
            BattleParticipantRole::PrimaryAttacker,
            BattleParticipantRole::CoAttacker => CombatAlertType::AttackResolved,
            BattleParticipantRole::PrimaryDefender,
            BattleParticipantRole::SupportDefender => CombatAlertType::DefenseResolved,
        };
    }

    private function upsertBattleMessage(
        User $user,
        Battle $battle,
        ?BattleLog $log,
        CombatAlertType $alertType,
        string $title,
        string $body,
        bool $urgent = false,
    ): PlayerMessage {
        return PlayerMessage::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'battle_id' => $battle->id,
                'combat_alert_type' => $alertType->value,
            ],
            [
                'battle_log_id' => $log?->id,
                'category' => self::BATTLE_INBOX_CATEGORY,
                'title' => $title,
                'body' => $body,
                'is_urgent' => $urgent || $alertType->isUrgent(),
                'related_game_round_id' => $battle->game_round_id,
            ],
        );
    }
}
