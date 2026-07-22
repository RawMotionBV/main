<?php

namespace App\Enums;

enum DefenseLayerType: string
{
    case Shield = 'shield';
    case Station = 'station';
    case Turret = 'turret';
    case Generator = 'generator';
    case Orbital = 'orbital';

    public function label(): string
    {
        return match ($this) {
            self::Shield => __('Shield'),
            self::Station => __('Station'),
            self::Turret => __('Turret'),
            self::Generator => __('Shield generator'),
            self::Orbital => __('Orbital defense'),
        };
    }

    public function absorbsFirst(): bool
    {
        return match ($this) {
            self::Shield, self::Generator => true,
            default => false,
        };
    }
}
