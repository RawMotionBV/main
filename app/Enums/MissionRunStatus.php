<?php

namespace App\Enums;

enum MissionRunStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Completed = 'completed';
    case Failed = 'failed';
}
