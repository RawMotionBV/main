<?php

namespace App\Services;

use App\Enums\ShipStatus;
use App\Exceptions\InsufficientResourcesException;
use App\Models\EventLog;
use App\Models\GameRound;
use App\Models\Ship;
use App\Models\User;
use App\Services\Economy\ResourceLedgerService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipRepairService
{
    public function __construct(
        private ResourceLedgerService $resourceLedgerService,
    ) {}

    /**
     * Repair a damaged ship owned by the given user.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function repair(User $user, Ship $ship): void
    {
        if ($ship->user_id !== $user->id) {
            throw new AuthorizationException('This ship does not belong to you.');
        }

        if ($ship->status !== ShipStatus::Damaged) {
            throw ValidationException::withMessages([
                'repair' => __('Only damaged ships can be repaired.'),
            ]);
        }

        DB::transaction(function () use ($user, $ship): void {
            try {
                $this->resourceLedgerService->deduct(
                    $user,
                    GameRound::active(),
                    ['electricity' => $ship->repair_cost_credits],
                );
            } catch (InsufficientResourcesException) {
                throw ValidationException::withMessages([
                    'repair' => __(
                        'Insufficient Electricity to repair :name. Required: :cost.',
                        ['name' => $ship->name, 'cost' => number_format($ship->repair_cost_credits)],
                    ),
                ]);
            }

            $ship->update([
                'status' => ShipStatus::Idle,
                'health' => $ship->fullHealth(),
            ]);

            EventLog::query()->create([
                'user_id' => $user->id,
                'category' => 'fleet',
                'title' => 'Ship repaired',
                'body' => sprintf(
                    '%s was restored to operational status for %s Electricity.',
                    $ship->name,
                    number_format($ship->repair_cost_credits),
                ),
                'happened_at' => now(),
            ]);
        });
    }
}
