<?php

namespace App\Enums;

enum SeasonUnlockTreeCategory: string
{
    case Buildings = 'buildings';
    case Ships = 'ships';
    case Mines = 'mines';
    case Research = 'research';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Buildings => __('Buildings'),
            self::Ships => __('Ships'),
            self::Mines => __('Mines'),
            self::Research => __('Research'),
            self::General => __('General'),
        };
    }
}
