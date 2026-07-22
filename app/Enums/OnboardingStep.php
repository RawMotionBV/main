<?php

namespace App\Enums;

enum OnboardingStep: int
{
    case Resources = 0;
    case Mining = 1;
    case Fleet = 2;
    case Mission = 3;
    case Events = 4;
    case Sector = 5;

    /**
     * @return list<self>
     */
    public static function ordered(): array
    {
        return [
            self::Resources,
            self::Mining,
            self::Fleet,
            self::Mission,
            self::Events,
            self::Sector,
        ];
    }

    public function key(): string
    {
        return match ($this) {
            self::Resources => 'resources',
            self::Mining => 'mining',
            self::Fleet => 'fleet',
            self::Mission => 'mission',
            self::Events => 'events',
            self::Sector => 'sector',
        };
    }

    public static function fromKey(string $key): ?self
    {
        foreach (self::ordered() as $step) {
            if ($step->key() === $key) {
                return $step;
            }
        }

        return null;
    }

    public function next(): ?self
    {
        $ordered = self::ordered();
        $index = array_search($this, $ordered, true);

        if ($index === false || $index >= count($ordered) - 1) {
            return null;
        }

        return $ordered[$index + 1];
    }

    public function position(): int
    {
        $index = array_search($this, self::ordered(), true);

        return $index === false ? 0 : $index + 1;
    }
}
