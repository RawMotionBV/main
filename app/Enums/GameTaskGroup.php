<?php

namespace App\Enums;

/**
 * Logical queue groups for the universal game task manager.
 * Maps to {@see TimedQueueType} rows in `timed_queue_items` for gameplay queues.
 */
enum GameTaskGroup: string
{
    case ResearchQueue = 'research_queue';
    case BuildingQueue = 'building_queue';
    case ShipyardQueue = 'shipyard_queue';
    case Combat = 'combat';
    case System = 'system';

    public static function fromQueueType(TimedQueueType $type): self
    {
        return match ($type) {
            TimedQueueType::Research => self::ResearchQueue,
            TimedQueueType::Building => self::BuildingQueue,
            TimedQueueType::Shipyard => self::ShipyardQueue,
            TimedQueueType::FleetStrike,
            TimedQueueType::FleetStrikeCombat,
            TimedQueueType::FleetStrikeReturn,
            TimedQueueType::FleetSupportTransit,
            TimedQueueType::FleetSupportReturn,
            TimedQueueType::DefenseLayerRecharge => self::Combat,
        };
    }
}
