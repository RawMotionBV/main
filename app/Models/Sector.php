<?php

namespace App\Models;

use App\Enums\SectorDangerLevel;
use App\Enums\SectorResourceFocus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sector extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'danger_level',
        'resource_focus',
        'min_commander_level',
        'is_starting_sector',
        'is_active',
        'controlling_faction_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'danger_level' => SectorDangerLevel::class,
            'resource_focus' => SectorResourceFocus::class,
            'min_commander_level' => 'integer',
            'is_starting_sector' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function playerProfiles(): HasMany
    {
        return $this->hasMany(PlayerProfile::class, 'current_sector_id');
    }

    public function discoverers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'player_sectors')
            ->withPivot('discovered_at')
            ->withTimestamps();
    }

    public function controllingFaction(): BelongsTo
    {
        return $this->belongsTo(Faction::class, 'controlling_faction_id');
    }
}
