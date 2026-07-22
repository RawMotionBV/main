<?php

namespace App\Enums;

enum PlanetBuildingSlotState: string
{
    case Locked = 'locked';
    case Empty = 'empty';
    case Occupied = 'occupied';
}
