<?php

namespace App\Enums;

enum MissionRunOutcome: string
{
    case Success = 'success';
    case Partial = 'partial';
    case Failure = 'failure';
}
