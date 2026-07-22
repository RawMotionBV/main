<?php

namespace App\Models;

use App\Enums\AllianceRole;
use App\Enums\AllianceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alliance extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'game_round_id',
        'sector_id',
        'founder_user_id',
        'name',
        'slug',
        'description',
        'tag',
        'motto',
        'member_count',
        'max_members',
        'status',
        'activated_at',
        'activation_fee_cents',
        'activation_paid_at',
        'activation_reference',
        'activation_paid_by_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activation_fee_cents' => 'integer',
            'member_count' => 'integer',
            'max_members' => 'integer',
            'activated_at' => 'datetime',
            'activation_paid_at' => 'datetime',
            'status' => AllianceStatus::class,
        ];
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function founder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'founder_user_id');
    }

    public function activationPayer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activation_paid_by_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(AllianceMember::class);
    }

    public function activeMembers(): HasMany
    {
        return $this->members()->whereNull('left_at');
    }

    public function supportTroops(): HasMany
    {
        return $this->hasMany(AllianceSupportTroop::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AllianceAuditLog::class);
    }

    public function roundActivations(): HasMany
    {
        return $this->hasMany(AllianceRoundActivation::class);
    }

    public function isActivated(): bool
    {
        if ($this->activation_paid_at !== null) {
            return true;
        }

        return $this->status === AllianceStatus::Active;
    }

    public function activeMemberCount(): int
    {
        return $this->activeMembers()->count();
    }

    public function memberRole(User $user): ?AllianceRole
    {
        $member = $this->activeMembers()->where('user_id', $user->id)->first();

        return $member ? AllianceRole::from($member->role) : null;
    }
}
