<?php

namespace App\Services\Alliances;

use App\Models\Alliance;
use App\Models\User;
use App\Support\AlliancePermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

/**
 * Records €9.99 (999 cents) activation per round — founder pays (v1: internal ledger reference, no PSP).
 */
final class AllianceActivationService
{
    public function __construct(
        private readonly AllianceAuthorizationService $authorization,
    ) {}

    public function pay(User $payer, Alliance $alliance, ?string $paymentReference = null): Alliance
    {
        if ($alliance->isActivated()) {
            throw ValidationException::withMessages(['alliance' => __('Alliance is already activated for this round.')]);
        }

        if (! $this->authorization->can($payer, AlliancePermission::PAY_ACTIVATION, $alliance)) {
            throw ValidationException::withMessages(['alliance' => __('Only the Supreme Commander can pay activation.')]);
        }

        $reference = $paymentReference ?: ('ALL-'.Str::upper(Str::random(10)));

        return DB::transaction(function () use ($alliance, $payer, $reference): Alliance {
            $paidAt = now();
            $alliance->update([
                'activation_paid_at' => $paidAt,
                'activation_paid_by_user_id' => $payer->id,
                'activation_reference' => $reference,
                'status' => \App\Enums\AllianceStatus::Active,
                'activated_at' => $paidAt,
            ]);

            \App\Models\AllianceRoundActivation::query()->updateOrCreate(
                [
                    'alliance_id' => $alliance->id,
                    'game_round_id' => $alliance->game_round_id,
                ],
                [
                    'amount_cents' => $alliance->activation_fee_cents ?: 999,
                    'currency' => 'EUR',
                    'status' => \App\Enums\AllianceActivationStatus::Paid,
                    'paid_at' => $paidAt,
                    'payment_reference' => $reference,
                    'activated_at' => $paidAt,
                ],
            );

            AllianceAudit::log($alliance, $alliance->gameRound, $payer, 'alliance.activated', __('Season activation paid (€:amount).', [
                'amount' => number_format($alliance->activation_fee_cents / 100, 2),
            ]), [
                'reference' => $reference,
                'fee_cents' => $alliance->activation_fee_cents,
            ]);

            return $alliance->fresh();
        });
    }
}
