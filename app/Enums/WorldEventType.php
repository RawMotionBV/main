<?php

namespace App\Enums;

enum WorldEventType: string
{
    case Informational = 'informational';
    case MiningModifier = 'mining_modifier';
    case MissionRisk = 'mission_risk';
    case TravelWarning = 'travel_warning';
    case FactionFlavor = 'faction_flavor';
    case Choice = 'choice';
}
