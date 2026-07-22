<?php

namespace App\Enums;

enum SeasonEntityType: string
{
    case BuildingDefinition = 'building_definition';
    case ShipDefinition = 'ship_definition';
    case ShipTemplate = 'ship_template';
    case ResearchDefinition = 'research_definition';
    case MiningAction = 'mining_action';
    case Resource = 'resource';
    case Mission = 'mission';
    case ShipInstance = 'ship_instance';

    public function label(): string
    {
        return match ($this) {
            self::BuildingDefinition => __('Building'),
            self::ShipDefinition => __('Ship (yard)'),
            self::ShipTemplate => __('Ship template'),
            self::ResearchDefinition => __('Research'),
            self::MiningAction => __('Mining action'),
            self::Resource => __('Resource (per unit)'),
            self::Mission => __('Mission'),
            self::ShipInstance => __('Owned ship (hull)'),
        };
    }
}
