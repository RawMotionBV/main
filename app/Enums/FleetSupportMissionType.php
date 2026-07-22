<?php

namespace App\Enums;

enum FleetSupportMissionType: string
{
    case Reinforcement = 'reinforcement';
    case Interception = 'interception';

    public function label(): string
    {
        return match ($this) {
            self::Reinforcement => __('Reinforcement'),
            self::Interception => __('Interception'),
        };
    }
}
