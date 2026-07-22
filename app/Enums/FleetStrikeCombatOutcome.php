<?php

namespace App\Enums;

enum FleetStrikeCombatOutcome: string
{
    case Win = 'win';
    case Loss = 'loss';
    case Draw = 'draw';
    case Retreat = 'retreat';

    public function label(): string
    {
        return match ($this) {
            self::Win => __('Victory'),
            self::Loss => __('Defeat'),
            self::Draw => __('Stalemate'),
            self::Retreat => __('Retreat'),
        };
    }

    public function toWinnerSide(): ?BattleWinnerSide
    {
        return match ($this) {
            self::Win => BattleWinnerSide::Attackers,
            self::Loss => BattleWinnerSide::Defenders,
            self::Draw, self::Retreat => null,
        };
    }
}
