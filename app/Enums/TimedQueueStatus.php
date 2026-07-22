<?php

namespace App\Enums;

enum TimedQueueStatus: string
{
    case Queued = 'queued';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
