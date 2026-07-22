<?php

namespace App\Enums;

enum DefenseLayerState: string
{
    case Active = 'active';
    case Damaged = 'damaged';
    case Depleted = 'depleted';
    case Recharging = 'recharging';
    case Destroyed = 'destroyed';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('Active'),
            self::Damaged => __('Damaged'),
            self::Depleted => __('Depleted'),
            self::Recharging => __('Recharging'),
            self::Destroyed => __('Destroyed'),
            self::Offline => __('Offline'),
        };
    }

    public function contributesToCombat(): bool
    {
        return in_array($this, [self::Active, self::Damaged], true);
    }
}
