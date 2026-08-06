<?php

namespace App\Enums;

enum AchievementRecipientType: string
{
    case Student = 'student';
    case Teacher = 'teacher';
    case Team = 'team';
    case School = 'school';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Siswa',
            self::Teacher => 'Guru',
            self::Team => 'Tim',
            self::School => 'Sekolah',
        };
    }
}
