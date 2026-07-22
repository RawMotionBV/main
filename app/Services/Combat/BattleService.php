<?php

namespace App\Services\Combat;

use App\Enums\BattleParticipantRole;
use App\Enums\BattleStatus;
use App\Models\Battle;
use App\Models\BattleParticipant;
use App\Models\User;
use App\Services\Balance\GameBalanceService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BattleService
{
    /**
     * @var list<string>
     */
    public const BALANCE_SNAPSHOT_KEYS = [
        'combat.attack_duration_minutes',
        'combat.defense_window_minutes',
        'combat.defense_stop_threshold_ratio',
        'combat.loot_power_ratio_denominator',
        'loot.enabled_resources',
        'loot.max_percent_per_resource',
        'loot.min_winner_margin',
    ];

    public function __construct(
        private readonly GameBalanceService $gameBalance,
        private readonly ShipCommitmentService $shipCommitment,
        private readonly BalanceCombatResolver $combatResolver,
        private readonly LootService $lootService,
    ) {}

    /**
     * @throws ValidationException
     */
    public function launch(User $attacker, User $defender, int $shipsCommitted, ?Carbon $launchedAt = null): Battle
    {
        if ($attacker->id === $defender->id) {
            throw ValidationException::withMessages([
                'battle' => __('Cannot assault your own command.'),
            ]);
        }

        $this->shipCommitment->assertCanCommit($attacker, $shipsCommitted);

        $launchedAt ??= now();

        $attackDuration = (int) $this->gameBalance->get('combat.attack_duration_minutes', 240);
        $defenseWindow = (int) $this->gameBalance->get('combat.defense_window_minutes', 120);

        $snapshot = $this->gameBalance->snapshotKeys(self::BALANCE_SNAPSHOT_KEYS);

        $ships = $this->shipCommitment->topShipsForCommitment($attacker, $shipsCommitted);
        $attackPower = $this->shipCommitment->attackPowerForShips($ships);

        return DB::transaction(function () use ($attacker, $defender, $shipsCommitted, $launchedAt, $attackDuration, $defenseWindow, $snapshot, $attackPower): Battle {
            $profile = $attacker->playerProfile;

            $battle = Battle::query()->create([
                'attacker_user_id' => $attacker->id,
                'defender_user_id' => $defender->id,
                'sector_id' => $profile?->current_sector_id,
                'status' => BattleStatus::DefenseOpen,
                'launched_at' => $launchedAt,
                'defense_deadline_at' => $launchedAt->copy()->addMinutes($defenseWindow),
                'resolves_at' => $launchedAt->copy()->addMinutes($attackDuration),
                'balance_snapshot' => $snapshot,
            ]);

            BattleParticipant::query()->create([
                'battle_id' => $battle->id,
                'user_id' => $attacker->id,
                'role' => BattleParticipantRole::Attacker,
                'ships_committed' => $shipsCommitted,
                'attack_power' => $attackPower,
                'defense_power' => 0,
            ]);

            return $battle;
        });
    }

    /**
     * @throws ValidationException
     */
    public function commitDefense(Battle $battle, User $defender, int $shipsCommitted): BattleParticipant
    {
        if ($battle->defender_user_id !== $defender->id) {
            throw ValidationException::withMessages(['battle' => __('You are not the defender in this battle.')]);
        }

        if (! in_array($battle->status, [BattleStatus::PendingDefense, BattleStatus::DefenseOpen], true)) {
            throw ValidationException::withMessages(['battle' => __('Defense window is closed.')]);
        }

        if (now()->greaterThan($battle->defense_deadline_at)) {
            throw ValidationException::withMessages(['battle' => __('Defense deadline has passed.')]);
        }

        $this->shipCommitment->assertCanCommit($defender, $shipsCommitted, $battle->id);

        $ships = $this->shipCommitment->topShipsForCommitment($defender, $shipsCommitted);
        $defensePower = $this->shipCommitment->defensePowerForShips($ships);

        return DB::transaction(function () use ($battle, $defender, $shipsCommitted, $defensePower): BattleParticipant {
            return BattleParticipant::query()->updateOrCreate(
                [
                    'battle_id' => $battle->id,
                    'user_id' => $defender->id,
                    'role' => BattleParticipantRole::Defender,
                ],
                [
                    'ships_committed' => $shipsCommitted,
                    'defense_power' => $defensePower,
                ],
            );
        });
    }

    public function syncLifecycle(Battle $battle): Battle
    {
        if (in_array($battle->status, [BattleStatus::Resolved, BattleStatus::Cancelled], true)) {
            return $battle;
        }

        $now = now();

        if ($battle->status === BattleStatus::DefenseOpen && $now->greaterThanOrEqualTo($battle->defense_deadline_at)) {
            $battle->update(['status' => BattleStatus::Locked]);
            $battle->refresh();
        }

        if ($battle->status === BattleStatus::Locked && $now->greaterThanOrEqualTo($battle->resolves_at)) {
            $battle->update(['status' => BattleStatus::Resolving]);
            $battle->refresh();
        }

        return $battle;
    }

    public function resolve(Battle $battle): Battle
    {
        $battle = $this->syncLifecycle($battle);

        if ($battle->status === BattleStatus::Resolved) {
            return $battle;
        }

        if ($battle->resolves_at->isFuture()) {
            return $battle;
        }

        return DB::transaction(function () use ($battle): Battle {
            /** @var Battle $locked */
            $locked = Battle::query()->whereKey($battle->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === BattleStatus::Resolved) {
                return $locked;
            }

            $locked->update(['status' => BattleStatus::Resolving]);

            $attackerParticipant = $locked->participants()
                ->where('role', BattleParticipantRole::Attacker)
                ->first();

            $defenderParticipant = $locked->participants()
                ->where('role', BattleParticipantRole::Defender)
                ->first();

            $attackPower = (int) ($attackerParticipant?->attack_power ?? 0);
            $defensePower = (int) ($defenderParticipant?->defense_power ?? 0);

            $outcome = $this->combatResolver->resolve($locked, $attackPower, $defensePower);

            $lootApplied = [];
            if (
                $outcome['loot_multiplier'] > 0
                && $outcome['winner_user_id'] === $locked->attacker_user_id
                && $locked->defender_user_id !== null
            ) {
                $winner = User::query()->findOrFail($locked->attacker_user_id);
                $loser = User::query()->findOrFail($locked->defender_user_id);
                $lootApplied = $this->lootService->applyForBattle(
                    $locked,
                    $winner,
                    $loser,
                    $outcome['loot_multiplier'],
                );

                $attackerParticipant?->update(['loot_applied' => $lootApplied]);
            }

            $locked->update([
                'status' => BattleStatus::Resolved,
                'winner_user_id' => $outcome['winner_user_id'],
                'resolution_summary' => $outcome['summary'],
                'resolved_at' => now(),
            ]);

            return $locked->fresh(['participants']);
        });
    }

    public function resolveDueBattles(): int
    {
        $count = 0;

        Battle::query()
            ->whereIn('status', [BattleStatus::DefenseOpen, BattleStatus::Locked, BattleStatus::Resolving])
            ->where('resolves_at', '<=', now())
            ->orderBy('id')
            ->each(function (Battle $battle) use (&$count): void {
                $this->resolve($battle);
                $count++;
            });

        return $count;
    }
}
