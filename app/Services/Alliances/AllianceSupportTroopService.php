<?php

namespace App\Services\Alliances;

use App\Enums\AllianceRole;
use App\Models\Alliance;
use App\Models\AllianceSupportTroop;
use App\Models\User;
use App\Support\AlliancePermission;
use Illuminate\Validation\ValidationException;

final class AllianceSupportTroopService
{
    public function pledge(User $user, Alliance $alliance, int $troopCount, ?User $toUser = null, ?string $note = null): AllianceSupportTroop
    {
        if ($troopCount < 1) {
            throw ValidationException::withMessages(['troop_count' => __('Troop count must be at least 1.')]);
        }

        $max = (int) config('galactic.alliances.support_troops.max_per_pledge', 1000);
        if ($troopCount > $max) {
            throw ValidationException::withMessages(['troop_count' => __('Maximum :max troops per pledge.', ['max' => $max])]);
        }

        $member = $alliance->activeMembers()->where('user_id', $user->id)->first();
        if (! $member) {
            throw ValidationException::withMessages(['alliance' => __('You must be a member to pledge troops.')]);
        }

        $role = $member->role instanceof AllianceRole ? $member->role : AllianceRole::from($member->role);
        if (! AlliancePermission::allows($role, AlliancePermission::PLEDGE_SUPPORT_TROOPS)) {
            throw ValidationException::withMessages(['alliance' => __('You cannot pledge support troops.')]);
        }

        if (! $alliance->isActivated()) {
            throw ValidationException::withMessages(['alliance' => __('Alliance must be activated first.')]);
        }

        if ($toUser && ! $alliance->activeMembers()->where('user_id', $toUser->id)->exists()) {
            throw ValidationException::withMessages(['to_user' => __('Recipient must be in the same alliance.')]);
        }

        $pledge = AllianceSupportTroop::query()->create([
            'alliance_id' => $alliance->id,
            'game_round_id' => $alliance->game_round_id,
            'from_user_id' => $user->id,
            'to_user_id' => $toUser?->id,
            'troop_count' => $troopCount,
            'status' => \App\Enums\AllianceSupportTroopStatus::Pledged,
            'note' => $note,
        ]);

        AllianceAudit::log($alliance, $alliance->gameRound, $user, 'support_troops.pledged', __('Pledged :count support troops.', [
            'count' => $troopCount,
        ]), ['pledge_id' => $pledge->id]);

        return $pledge;
    }
}
