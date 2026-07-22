<?php

namespace App\Models;

use App\Enums\FleetIntendedRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fleet extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_round_id',
        'planet_id',
        'name',
        'intended_role',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'intended_role' => FleetIntendedRole::class,
            'sort_order' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function planet(): BelongsTo
    {
        return $this->belongsTo(Planet::class);
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    /**
     * @return HasMany<Ship, $this>
     */
    public function ships(): HasMany
    {
        return $this->hasMany(Ship::class);
    }
}
