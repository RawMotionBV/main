<?php

namespace App\Enums;

/**
 * Optional fleet intent for UI and future mission/combat routing (v1: label only).
 */
enum FleetIntendedRole: string
{
    case General = 'general';
    case Attack = 'attack';
    case Defense = 'defense';
    case Support = 'support';
    case Transport = 'transport';
    case Reinforcement = 'reinforcement';
    case Interception = 'interception';

    public function label(): string
    {
        return match ($this) {
            self::General => __('General'),
            self::Attack => __('Attack'),
            self::Defense => __('Defense'),
            self::Support => __('Support'),
            self::Transport => __('Transport'),
            self::Reinforcement => __('Reinforcement'),
            self::Interception => __('Interception'),
        };
    }
}
