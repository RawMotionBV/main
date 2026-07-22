<?php

namespace App\Enums;

enum PlayerWorldEventStatus: string
{
    case Active = 'active';
    case Read = 'read';
    case Resolved = 'resolved';
    case Expired = 'expired';
}
