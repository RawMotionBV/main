<?php

namespace App\Services\Alliances;

use App\Enums\AllianceActivationStatus;
use App\Enums\AllianceRole;
use App\Enums\AllianceStatus;
use App\Models\Alliance;
use App\Models\AllianceMember;
use App\Models\AllianceRoundActivation;
use App\Models\GameRound;
use App\Models\Sector;
use App\Models\User;
use App\Support\AlliancePermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AllianceService
{
    public function __construct(
        private readonly AlliancePointsService $pointsService,
        private readonly AllianceAuthorizationService $authorization,
    ) {}

    public function maxMembers(): int
    {
        return (int) config('galactic.alliances.max_members_per_alliance', 20);
    }

    public function activationFeeCents(): int
    {
        return (int) config('galactic.alliances.activation_fee_cents', 999);
    }

    /**
     * @param  array{name: string, tag: string, description?: string, motto?: string}  $data
     *
     * @throws ValidationException
     */
    public function create(User $founder, Sector $sector, array $data): Alliance
    {
        $round = GameRound::active();
        if (! $round) {
            throw ValidationException::withMessages(['round' => __('No active game round.')]);
        }

        return $this->createForRound(
            $founder,
            $round,
            $sector,
            $data['name'],
            $data['tag'],
            $data['description'] ?? $data['motto'] ?? null,
        );
    }

    /**
     * @throws ValidationException
     */
    public function createForRound(User $founder, GameRound $round, Sector $sector, string $name, string $tag, ?string $description = null): Alliance
    {
        $this->assertRoundAllowsRosterChanges($round);
        $this->assertNotInAllianceForRound($founder, $round);

        $profile = $founder->playerProfile;
        if ($profile?->current_sector_id !== $sector->id) {
            throw ValidationException::withMessages([
                'sector' => __('You must be stationed in this planet (sector) to found an alliance here.'),
            ]);
        }

        $tag = strtoupper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $tag) ?? '', 6, ''));

        if ($tag === '') {
            throw ValidationException::withMessages(['tag' => __('Alliance tag is required (letters/numbers, max 6).')]);
        }

        return DB::transaction(function () use ($founder, $round, $sector, $name, $tag, $description): Alliance {
            $slugBase = Str::slug($name.'-'.$tag.'-round-'.$round->id);
            $slug = $slugBase;
            $suffix = 1;
            while (Alliance::query()->where('slug', $slug)->exists()) {
                $slug = $slugBase.'-'.$suffix++;
            }

            $alliance = Alliance::query()->create([
                'game_round_id' => $round->id,
                'sector_id' => $sector->id,
                'founder_user_id' => $founder->id,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'tag' => $tag,
                'member_count' => 1,
                'max_members' => $this->maxMembers(),
                'status' => AllianceStatus::Pending,
                'activation_fee_cents' => $this->activationFeeCents(),
            ]);

            AllianceRoundActivation::query()->create([
                'alliance_id' => $alliance->id,
                'game_round_id' => $round->id,
                'amount_cents' => $this->activationFeeCents(),
                'currency' => 'EUR',
                'status' => AllianceActivationStatus::Pending,
            ]);

            AllianceMember::query()->create([
                'alliance_id' => $alliance->id,
                'game_round_id' => $round->id,
                'user_id' => $founder->id,
                'role' => AllianceRole::Leader,
                'joined_at' => now(),
            ]);

            $this->pointsService->ensureJoinSnapshot($founder, $round);

            AllianceAudit::log($alliance, $round, $founder, 'alliance.created', __('Alliance :name created (activation pending).', ['name' => $name]));

            return $alliance->fresh(['sector', 'founder']);
        });
    }

    /**
     * @throws ValidationException
     */
    public function join(User $user, Alliance $alliance): AllianceMember
    {
        $round = $alliance->gameRound ?? GameRound::query()->findOrFail($alliance->game_round_id);

        if (! $alliance->isActivated()) {
            throw ValidationException::withMessages([
                'alliance' => __('This alliance is not activated for the season yet.'),
            ]);
        }

        $this->assertRoundAllowsRosterChanges($round);
        $this->assertNotInAllianceForRound($user, $round);

        $profile = $user->playerProfile;
        if ($profile?->current_sector_id !== $alliance->sector_id) {
            throw ValidationException::withMessages([
                'alliance' => __('You must be in the same planet (sector) to join this alliance.'),
            ]);
        }

        return DB::transaction(function () use ($user, $alliance, $round): AllianceMember {
            /** @var Alliance $locked */
            $locked = Alliance::query()->whereKey($alliance->id)->lockForUpdate()->firstOrFail();

            if ($locked->activeMemberCount() >= $locked->max_members) {
                throw ValidationException::withMessages([
                    'alliance' => __('This alliance is full (:max members).', ['max' => $locked->max_members]),
                ]);
            }

            $member = AllianceMember::query()->create([
                'alliance_id' => $locked->id,
                'game_round_id' => $round->id,
                'user_id' => $user->id,
                'role' => AllianceRole::Operative,
                'joined_at' => now(),
            ]);

            $locked->update(['member_count' => $locked->activeMemberCount()]);

            $this->pointsService->ensureJoinSnapshot($user, $round);

            AllianceAudit::log($locked, $round, $user, 'alliance.joined', __(':name joined the alliance.', ['name' => $user->name]));

            return $member;
        });
    }

    /**
     * @throws ValidationException
     */
    public function leave(User $user, Alliance $alliance): void
    {
        $round = $alliance->gameRound ?? GameRound::query()->findOrFail($alliance->game_round_id);
        $this->assertRoundAllowsRosterChanges($round);

        DB::transaction(function () use ($user, $alliance, $round): void {
            /** @var AllianceMember|null $membership */
            $membership = AllianceMember::query()
                ->where('alliance_id', $alliance->id)
                ->where('user_id', $user->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->first();

            if ($membership === null) {
                throw ValidationException::withMessages([
                    'alliance' => __('You are not an active member of this alliance.'),
                ]);
            }

            if ($membership->role === AllianceRole::Leader) {
                $others = AllianceMember::query()
                    ->where('alliance_id', $alliance->id)
                    ->where('user_id', '!=', $user->id)
                    ->whereNull('left_at')
                    ->exists();

                if ($others) {
                    throw ValidationException::withMessages([
                        'alliance' => __('Transfer leadership before leaving, or disband the alliance.'),
                    ]);
                }
            }

            $membership->update(['left_at' => now()]);

            /** @var Alliance $locked */
            $locked = Alliance::query()->whereKey($alliance->id)->lockForUpdate()->firstOrFail();
            $locked->update(['member_count' => $locked->activeMemberCount()]);

            AllianceAudit::log($locked, $round, $user, 'alliance.left', __(':name left the alliance.', ['name' => $user->name]));
        });
    }

    public function activeMembership(User $user, GameRound $round): ?AllianceMember
    {
        return AllianceMember::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->whereNull('left_at')
            ->with('alliance.sector')
            ->first();
    }

    public function requestActivationPayment(User $user, Alliance $alliance): AllianceRoundActivation
    {
        if ($alliance->founder_user_id !== $user->id) {
            throw ValidationException::withMessages(['alliance' => __('Only the founder can request activation payment.')]);
        }

        $activation = AllianceRoundActivation::query()->firstOrCreate(
            [
                'alliance_id' => $alliance->id,
                'game_round_id' => $alliance->game_round_id,
            ],
            [
                'amount_cents' => $alliance->activation_fee_cents ?: $this->activationFeeCents(),
                'currency' => 'EUR',
                'status' => AllianceActivationStatus::Pending,
            ],
        );

        if ($activation->isSettled()) {
            throw ValidationException::withMessages(['alliance' => __('This alliance is already activated for the round.')]);
        }

        return $activation;
    }

    /**
     * @throws ValidationException
     */
    public function changeMemberRole(User $actor, Alliance $alliance, User $target, AllianceRole $newRole): AllianceMember
    {
        $round = $alliance->gameRound ?? GameRound::query()->findOrFail($alliance->game_round_id);
        $this->assertRoundAllowsRosterChanges($round);

        if (! $this->authorization->can($actor, AlliancePermission::CHANGE_MEMBER_ROLE, $alliance)
            && ! ($newRole === AllianceRole::Leader && $this->authorization->can($actor, AlliancePermission::TRANSFER_LEADERSHIP, $alliance))) {
            throw ValidationException::withMessages(['role' => __('You cannot change member roles.')]);
        }

        if (! $this->authorization->canManageMember($actor, $alliance, $target, $newRole)) {
            throw ValidationException::withMessages(['role' => __('You can only manage members below your rank.')]);
        }

        $targetMember = $alliance->activeMembers()->where('user_id', $target->id)->firstOrFail();
        $actorMember = $alliance->activeMembers()->where('user_id', $actor->id)->firstOrFail();

        return DB::transaction(function () use ($actorMember, $targetMember, $newRole, $alliance, $round, $actor, $target): AllianceMember {
            if ($newRole === AllianceRole::Leader) {
                $targetMember->update(['role' => AllianceRole::Leader]);
                $actorMember->update(['role' => AllianceRole::FleetCommander]);
                AllianceAudit::log($alliance, $round, $actor, 'alliance.leadership_transferred', __('Leadership transferred to :name.', [
                    'name' => $target->name,
                ]));
            } else {
                $targetMember->update(['role' => $newRole]);
                AllianceAudit::log($alliance, $round, $actor, 'member.role_changed', __('Role updated for :name.', [
                    'name' => $target->name,
                ]), ['role' => $newRole->value]);
            }

            return $targetMember->fresh();
        });
    }

    /**
     * @throws ValidationException
     */
    public function kickMember(User $actor, Alliance $alliance, User $target): void
    {
        $round = $alliance->gameRound ?? GameRound::query()->findOrFail($alliance->game_round_id);
        $this->assertRoundAllowsRosterChanges($round);

        if (! $this->authorization->can($actor, AlliancePermission::KICK_MEMBER, $alliance)) {
            throw ValidationException::withMessages(['member' => __('You cannot remove members.')]);
        }

        if (! $this->authorization->canManageMember($actor, $alliance, $target)) {
            throw ValidationException::withMessages(['member' => __('You can only remove members below your rank.')]);
        }

        $targetMember = $alliance->activeMembers()->where('user_id', $target->id)->first();
        if ($targetMember === null) {
            throw ValidationException::withMessages(['member' => __('Member not found.')]);
        }

        DB::transaction(function () use ($targetMember, $alliance, $round, $actor, $target): void {
            $targetMember->update(['left_at' => now()]);
            $alliance->update(['member_count' => $alliance->fresh()->activeMemberCount()]);

            AllianceAudit::log($alliance, $round, $actor, 'member.kicked', __(':name was removed.', [
                'name' => $target->name,
            ]));
        });
    }

    public function markActivationPaid(
        AllianceRoundActivation $activation,
        ?User $admin = null,
        ?string $paymentReference = null,
        AllianceActivationStatus $status = AllianceActivationStatus::Paid,
    ): Alliance {
        return DB::transaction(function () use ($activation, $admin, $paymentReference, $status): Alliance {
            /** @var AllianceRoundActivation $locked */
            $locked = AllianceRoundActivation::query()->lockForUpdate()->findOrFail($activation->id);

            $paidAt = now();
            $locked->update([
                'status' => $status,
                'paid_at' => $paidAt,
                'payment_reference' => $paymentReference,
                'activated_at' => $paidAt,
            ]);

            /** @var Alliance $alliance */
            $alliance = Alliance::query()->lockForUpdate()->findOrFail($locked->alliance_id);
            $alliance->update([
                'status' => AllianceStatus::Active,
                'activated_at' => $paidAt,
                'activation_paid_at' => $paidAt,
                'activation_reference' => $paymentReference,
                'activation_paid_by_user_id' => $admin?->id ?? $alliance->founder_user_id,
            ]);

            AllianceAudit::log(
                $alliance,
                $alliance->gameRound,
                $admin,
                'alliance.activation_paid',
                __('Round activation marked :status.', ['status' => $status->value]),
                ['payment_reference' => $paymentReference],
            );

            return $alliance->fresh();
        });
    }

    /**
     * @throws ValidationException
     */
    private function assertNotInAllianceForRound(User $user, GameRound $round): void
    {
        $exists = AllianceMember::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->whereNull('left_at')
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'alliance' => __('You already belong to an alliance this round.'),
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function assertRoundAllowsRosterChanges(GameRound $round): void
    {
        if (! $round->allowsAllianceRosterChanges()) {
            throw ValidationException::withMessages([
                'round' => __('Alliance rosters are locked for this round phase.'),
            ]);
        }
    }
}
