<?php

namespace App\Services\Alliances;

use App\Enums\AllianceSupportTroopStatus;
use App\Models\Alliance;
use App\Models\AllianceMember;
use App\Models\AllianceSupportTroop;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AllianceSupportService
{
    /**
     * @throws ValidationException
     */
    public function send(User $from, User $to, Alliance $alliance, int $quantity, ?string $notes = null): AllianceSupportTroop
    {
        if ($from->id === $to->id) {
            throw ValidationException::withMessages(['support' => __('Select another alliance member.')]);
        }

        $max = (int) config('galactic.alliances.support_troops.max_per_pledge', 1000);
        if ($quantity < 1 || $quantity > $max) {
            throw ValidationException::withMessages([
                'quantity' => __('Troop quantity must be between 1 and :max.', ['max' => $max]),
            ]);
        }

        $this->assertSameActiveAlliance($from, $to, $alliance);

        return DB::transaction(function () use ($from, $to, $alliance, $quantity, $notes): AllianceSupportTroop {
            $support = AllianceSupportTroop::query()->create([
                'alliance_id' => $alliance->id,
                'game_round_id' => $alliance->game_round_id,
                'from_user_id' => $from->id,
                'to_user_id' => $to->id,
                'troop_count' => $quantity,
                'status' => AllianceSupportTroopStatus::Pending,
                'note' => $notes,
            ]);

            AllianceAudit::log(
                $alliance,
                $alliance->gameRound,
                $from,
                'support.sent',
                __('Support pledge of :count troops to :name.', ['count' => $quantity, 'name' => $to->name]),
                ['support_id' => $support->id],
            );

            return $support;
        });
    }

    public function deliver(AllianceSupportTroop $support): AllianceSupportTroop
    {
        $support->update(['status' => AllianceSupportTroopStatus::Delivered]);

        return $support->fresh();
    }

    /**
     * @throws ValidationException
     */
    private function assertSameActiveAlliance(User $from, User $to, Alliance $alliance): void
    {
        foreach ([$from, $to] as $user) {
            $member = AllianceMember::query()
                ->where('alliance_id', $alliance->id)
                ->where('user_id', $user->id)
                ->whereNull('left_at')
                ->exists();

            if (! $member) {
                throw ValidationException::withMessages([
                    'support' => __('Both commanders must be active members of this alliance.'),
                ]);
            }
        }
    }
}
