<?php

namespace App\Enums;

enum BuildingQueueAction: string
{
    case Construct = 'construct';
    case Upgrade = 'upgrade';
}
