<?php

namespace App\Enums;

enum FactionStance: string
{
    case Hostile = 'hostile';
    case Unfriendly = 'unfriendly';
    case Neutral = 'neutral';
    case Friendly = 'friendly';
    case Allied = 'allied';
}
