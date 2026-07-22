<?php

namespace App\Enums;

enum BattleParticipantRole: string
{
    /** Legacy timed PvP combat */
    case Attacker = 'attacker';

    case Defender = 'defender';

    /** War v1 group battles */
    case PrimaryAttacker = 'primary_attacker';

    case CoAttacker = 'co_attacker';

    case PrimaryDefender = 'primary_defender';

    case SupportDefender = 'support_defender';
}
