<?php

namespace App\Services\Alliances;

use App\Enums\AllianceRole;
use App\Models\Alliance;
use App\Models\AllianceMember;
use App\Models\User;
use App\Support\AlliancePermission;

/**
 * Central gate for alliance actions — use from services/controllers, not Blade conditionals.
 */
final class AllianceAuthorizationService
{
    public function can(User $user, string $permission, ?Alliance $alliance = null): bool
    {
        if ($alliance === null) {
            return in_array($permission, [
                AlliancePermission::CREATE_ALLIANCE,
                AlliancePermission::VIEW_LEADERBOARD,
            ], true);
        }

        $role = $this->roleIn($user, $alliance);
        if ($role === null) {
            return $permission === AlliancePermission::JOIN_ALLIANCE;
        }

        return AlliancePermission::allows($role, $permission);
    }

    public function roleIn(User $user, Alliance $alliance): ?AllianceRole
    {
        $member = $alliance->activeMembers()->where('user_id', $user->id)->first();

        if ($member === null) {
            return null;
        }

        return $member->role instanceof AllianceRole
            ? $member->role
            : AllianceRole::from($member->role);
    }

    public function membership(User $user, Alliance $alliance): ?AllianceMember
    {
        return $alliance->activeMembers()->where('user_id', $user->id)->first();
    }

    /**
     * Higher rank may manage strictly lower rank; peers and upward targets are denied.
     */
    public function canManageMember(User $actor, Alliance $alliance, User $target, ?AllianceRole $newRole = null): bool
    {
        $actorRole = $this->roleIn($actor, $alliance);
        $targetMember = $alliance->activeMembers()->where('user_id', $target->id)->first();

        if ($actorRole === null || $targetMember === null) {
            return false;
        }

        $targetRole = $targetMember->role instanceof AllianceRole
            ? $targetMember->role
            : AllianceRole::from($targetMember->role);

        if ($newRole === AllianceRole::Leader) {
            return $actorRole === AllianceRole::Leader && $targetRole !== AllianceRole::Leader;
        }

        if ($targetRole === AllianceRole::Leader && $newRole !== AllianceRole::Leader) {
            return false;
        }

        if (! $actorRole->canManage($targetRole)) {
            return false;
        }

        if ($newRole !== null && $newRole !== AllianceRole::Leader && ! $actorRole->canManage($newRole)) {
            return false;
        }

        return true;
    }
}
