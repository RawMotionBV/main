<?php

namespace App\Enums;

enum BattleLogEventType: string
{
    case BattleStarted = 'battle_started';
    case PowerComputed = 'power_computed';
    case OutcomeDecided = 'outcome_decided';
    case ScoresApplied = 'scores_applied';
    case ShipLossesApplied = 'ship_losses_applied';
    case LootTransferred = 'loot_transferred';
    case PlanetDamaged = 'planet_damaged';
    case DefenseLayersApplied = 'defense_layers_applied';
    case FleetReturning = 'fleet_returning';
}
