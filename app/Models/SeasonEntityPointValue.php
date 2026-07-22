<?php

namespace App\Models;

use App\Enums\SeasonEntityType;
use Illuminate\Database\Eloquent\Model;

class SeasonEntityPointValue extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'entity_type',
        'entity_id',
        'entity_key',
        'points',
        'points_per_level',
        'label',
        'notes',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entity_type' => SeasonEntityType::class,
            'entity_id' => 'integer',
            'points' => 'integer',
            'points_per_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
