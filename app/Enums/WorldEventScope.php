<?php

namespace App\Enums;

enum WorldEventScope: string
{
    case Global = 'global';
    case Sector = 'sector';
    case Faction = 'faction';
}
