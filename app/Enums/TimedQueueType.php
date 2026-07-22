<?php

namespace App\Enums;

enum TimedQueueType: string
{
    case Research = 'research';
    case Shipyard = 'shipyard';
    case Building = 'building';
    case FleetStrike = 'fleet_strike';
    case FleetStrikeCombat = 'fleet_strike_combat';
    case FleetStrikeReturn = 'fleet_strike_return';
    case FleetSupportTransit = 'fleet_support_transit';
    case FleetSupportReturn = 'fleet_support_return';
    case DefenseLayerRecharge = 'defense_layer_recharge';
}
