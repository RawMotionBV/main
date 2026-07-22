<?php

namespace App\Enums;

enum GameRoundSeasonPhase: string
{
    case PreSeason = 'pre_season';
    case Active = 'active';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::PreSeason => __('Pre-season'),
            self::Active => __('Active season'),
        };
    }
}
