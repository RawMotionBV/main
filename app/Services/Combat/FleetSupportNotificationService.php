<?php

namespace App\Services\Combat;

use App\Models\FleetSupportMission;
use App\Models\PlayerMessage;
use App\Models\User;
use App\Services\Combat\CombatNotificationService;

final class FleetSupportNotificationService
{
    public function missionStationed(FleetSupportMission $mission): void
    {
        $this->notify($mission->user, __('Reinforcements stationed'), __('Your fleet is defending :world.', [
            'world' => $mission->targetPlanet?->name ?? '?',
        ]));

        if ((int) $mission->beneficiary_user_id !== (int) $mission->user_id) {
            $beneficiary = $mission->beneficiary;
            if ($beneficiary instanceof User) {
                $this->notify($beneficiary, __('Allied reinforcements inbound'), __('An ally stationed hulls at :world.', [
                    'world' => $mission->targetPlanet?->name ?? '?',
                ]));
            }
        }
    }

    public function missionApplied(FleetSupportMission $mission): void
    {
        $this->notify($mission->user, __('Interception complete'), __('Your fleet engaged hostile strike #:strike.', [
            'strike' => $mission->fleet_strike_id,
        ]));
    }

    public function missionExpired(FleetSupportMission $mission): void
    {
        $this->notify($mission->user, __('Support mission expired'), __('Arrival missed the defense window — hulls released.'));
    }

    private function notify(User $user, string $title, string $body): void
    {
        PlayerMessage::query()->create([
            'user_id' => $user->id,
            'category' => 'support_ops',
            'title' => $title,
            'body' => $body,
        ]);
    }
}
