<?php

namespace App\Enums;

enum AllianceStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Disbanded = 'disbanded';
}
