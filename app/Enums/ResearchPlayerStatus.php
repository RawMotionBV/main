<?php

namespace App\Enums;

enum ResearchPlayerStatus: string
{
    case Locked = 'locked';
    case Available = 'available';
    case Queued = 'queued';
    case InProgress = 'in_progress';
    case Completed = 'completed';
}
