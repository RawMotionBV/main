<?php

namespace App\Models;

use App\Enums\GameRoundSeasonPhase;
use App\Enums\GameRoundStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GameRound extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'sequence',
        'name',
        'start_at',
        'end_at',
        'duration_weeks',
        'status',
        'is_active',
        'notes',
        'rolled_over_at',
        'season_phase',
        'active_season_start_at',
        'membership_locked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'duration_weeks' => 'integer',
            'is_active' => 'boolean',
            'rolled_over_at' => 'datetime',
            'active_season_start_at' => 'datetime',
            'membership_locked_at' => 'datetime',
            'season_phase' => GameRoundSeasonPhase::class,
        ];
    }

    /**
     * @return HasOne<GameRoundArchive, $this>
     */
    public function archive(): HasOne
    {
        return $this->hasOne(GameRoundArchive::class);
    }

    /**
     * @return HasMany<Alliance, $this>
     */
    public function alliances(): HasMany
    {
        return $this->hasMany(Alliance::class);
    }

    /**
     * @return HasMany<PlayerRoundScore, $this>
     */
    public function playerRoundScores(): HasMany
    {
        return $this->hasMany(PlayerRoundScore::class);
    }

    public function syncActiveSeasonStart(): void
    {
        if ($this->start_at && ! $this->active_season_start_at) {
            $weeks = (int) config('galactic.alliances.pre_season_weeks', 1);
            $this->active_season_start_at = $this->start_at->copy()->addWeeks($weeks);
        }
    }

    public function seasonPhase(): GameRoundSeasonPhase
    {
        $stored = $this->season_phase;
        if ($stored instanceof GameRoundSeasonPhase) {
            return $stored;
        }

        return GameRoundSeasonPhase::PreSeason;
    }

    public function isPreSeason(): bool
    {
        return $this->seasonPhase() === GameRoundSeasonPhase::PreSeason;
    }

    public function isAllianceSeasonActive(): bool
    {
        return $this->seasonPhase() === GameRoundSeasonPhase::Active;
    }

    public function isMembershipLocked(): bool
    {
        return $this->membership_locked_at !== null
            && $this->membership_locked_at->isPast();
    }

    public function allowsAllianceRosterChanges(): bool
    {
        return $this->isPreSeason() && ! $this->isMembershipLocked();
    }

    public function syncEndFromDuration(): void
    {
        if ($this->start_at && $this->duration_weeks) {
            $this->end_at = $this->start_at->copy()->addWeeks($this->duration_weeks);
        }
    }

    public static function active(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->whereIn('status', [
                GameRoundStatus::Active->value,
                GameRoundStatus::Ending->value,
                'active',
            ])
            ->orderByDesc('start_at')
            ->first();
    }

    /**
     * Round accepting alliance founding / joins (pre-season on the active round, or next scheduled).
     */
    public static function registrationRound(): ?self
    {
        $active = static::active();
        if ($active !== null && $active->isPreSeason()) {
            return $active;
        }

        return static::query()
            ->where('is_active', false)
            ->where('status', GameRoundStatus::Scheduled->value)
            ->where('start_at', '>', now())
            ->orderBy('start_at')
            ->first();
    }

    /**
     * Round currently scoring alliance competition (active season phase).
     */
    public static function competitionRound(): ?self
    {
        $active = static::active();

        return ($active !== null && $active->isAllianceSeasonActive()) ? $active : null;
    }

    public function isEndingSoon(): bool
    {
        if (! $this->end_at) {
            return false;
        }

        return $this->end_at->isFuture() && $this->end_at->lte(now()->addDays(3));
    }

    public function hasEnded(): bool
    {
        return $this->end_at !== null && $this->end_at->isPast();
    }

    public function lifecycleLabel(): string
    {
        if ($this->rolled_over_at) {
            return GameRoundStatus::Archived->value;
        }

        return (string) $this->status;
    }
}
