<?php

namespace App\Enums;

enum AchievementCategory: string
{
    case Academic = 'academic';
    case NonAcademic = 'non_academic';
    case Institutional = 'institutional';

    public function label(): string
    {
        return match ($this) {
            self::Academic => 'Akademik',
            self::NonAcademic => 'Nonakademik',
            self::Institutional => 'Kelembagaan',
        };
    }
}
