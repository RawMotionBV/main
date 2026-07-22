<?php

namespace App\Enums;

enum ShipStatus: string
{
    case Idle = 'idle';
    case Active = 'active';
    case Damaged = 'damaged';
    case Deployed = 'deployed';
}
