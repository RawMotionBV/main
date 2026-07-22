<?php

namespace App\Enums;

enum CombatAlertType: string
{
    case UnderAttack = 'under_attack';
    case AttackResolved = 'attack_resolved';
    case DefenseResolved = 'defense_resolved';
    case SupportDefenseJoined = 'support_defense_joined';
    case CoAttackJoined = 'co_attack_joined';
    case BattlePointsApplied = 'battle_points_applied';

    public function isUrgent(): bool
    {
        return $this === self::UnderAttack;
    }
}
