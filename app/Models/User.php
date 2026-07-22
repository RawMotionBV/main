<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\HasAdminRoles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasAdminRoles, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->canAccessAdminPanel();
    }

    public function playerProfile(): HasOne
    {
        return $this->hasOne(PlayerProfile::class);
    }

    public function playerResource(): HasOne
    {
        return $this->hasOne(PlayerResource::class);
    }

    public function ships(): HasMany
    {
        return $this->hasMany(Ship::class);
    }

    public function missionRuns(): HasMany
    {
        return $this->hasMany(MissionRun::class);
    }

    public function timedQueueItems(): HasMany
    {
        return $this->hasMany(TimedQueueItem::class);
    }

    public function roundPlanetAssignments(): HasMany
    {
        return $this->hasMany(RoundPlanetAssignment::class);
    }

    public function eventLogs(): HasMany
    {
        return $this->hasMany(EventLog::class);
    }

    public function playerSectors(): HasMany
    {
        return $this->hasMany(PlayerSector::class);
    }

    public function playerFactionReputations(): HasMany
    {
        return $this->hasMany(PlayerFactionReputation::class);
    }

    public function encounterRuns(): HasMany
    {
        return $this->hasMany(EncounterRun::class);
    }

    public function playerWorldEvents(): HasMany
    {
        return $this->hasMany(PlayerWorldEvent::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function supportTicketUpdates(): HasMany
    {
        return $this->hasMany(SupportTicketUpdate::class);
    }

    public function playerMessages(): HasMany
    {
        return $this->hasMany(PlayerMessage::class);
    }

    public function marketTransactions(): HasMany
    {
        return $this->hasMany(MarketTransaction::class);
    }

    public function createdMessageCampaigns(): HasMany
    {
        return $this->hasMany(MessageCampaign::class, 'created_by_user_id');
    }

    public function allianceMemberships(): HasMany
    {
        return $this->hasMany(AllianceMember::class);
    }

    public function playerRoundScores(): HasMany
    {
        return $this->hasMany(PlayerRoundScore::class);
    }

    public function foundedAlliances(): HasMany
    {
        return $this->hasMany(Alliance::class, 'founder_user_id');
    }
}
