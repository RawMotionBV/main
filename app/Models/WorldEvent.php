<?php

namespace App\Models;

use App\Enums\PlayerWorldEventStatus;
use App\Enums\WorldEventScope;
use App\Enums\WorldEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorldEvent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'title',
        'description',
        'event_type',
        'scope',
        'weight',
        'is_active',
        'effect',
        'choices',
        'requires_choice',
        'duration_hours',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_type' => WorldEventType::class,
            'scope' => WorldEventScope::class,
            'weight' => 'integer',
            'is_active' => 'boolean',
            'effect' => 'array',
            'choices' => 'array',
            'requires_choice' => 'boolean',
            'duration_hours' => 'integer',
        ];
    }

    public function playerInstances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PlayerWorldEvent::class);
    }
}
