<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'group',
        'label',
        'description',
        'value_type',
        'value',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
