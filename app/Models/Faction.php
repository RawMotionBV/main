<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Faction extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'doctrine',
        'home_sector_id',
        'is_playable',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_playable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function homeSector(): BelongsTo
    {
        return $this->belongsTo(Sector::class, 'home_sector_id');
    }

    public function controlledSectors(): HasMany
    {
        return $this->hasMany(Sector::class, 'controlling_faction_id');
    }

    public function playerReputations(): HasMany
    {
        return $this->hasMany(PlayerFactionReputation::class);
    }
}
