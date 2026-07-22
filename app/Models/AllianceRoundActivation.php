<?php

namespace App\Models;

use App\Enums\AllianceActivationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllianceRoundActivation extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'alliance_id',
        'game_round_id',
        'amount_cents',
        'currency',
        'status',
        'paid_at',
        'payment_reference',
        'activated_at',
        'next_round_fee_waived',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'status' => AllianceActivationStatus::class,
            'paid_at' => 'datetime',
            'activated_at' => 'datetime',
            'next_round_fee_waived' => 'boolean',
        ];
    }

    public function alliance(): BelongsTo
    {
        return $this->belongsTo(Alliance::class);
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    public function isSettled(): bool
    {
        return in_array($this->status, [AllianceActivationStatus::Paid, AllianceActivationStatus::Waived], true);
    }
}
