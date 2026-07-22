<?php

namespace App\Enums;

enum ContentArticleType: string
{
    case News = 'news';
    case Update = 'update';
    case Guide = 'guide';
    case Devlog = 'devlog';
    case Event = 'event';
    case Evergreen = 'evergreen';

    public function label(): string
    {
        return match ($this) {
            self::News => 'News',
            self::Update => 'Update',
            self::Guide => 'Guide',
            self::Devlog => 'Devlog',
            self::Event => 'Event',
            self::Evergreen => 'Evergreen',
        };
    }
}
