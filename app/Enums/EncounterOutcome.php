<?php

namespace App\Enums;

enum EncounterOutcome: string
{
    case Victory = 'victory';
    case NarrowEscape = 'narrow_escape';
    case Defeat = 'defeat';
}
