<?php

namespace App\Enums;

enum AchievementLevel: string
{
    case School = 'school';
    case Subdistrict = 'subdistrict';
    case District = 'district';
    case Province = 'province';
    case National = 'national';
    case International = 'international';

    public function label(): string
    {
        return match ($this) {
            self::School => 'Sekolah',
            self::Subdistrict => 'Kecamatan',
            self::District => 'Kabupaten',
            self::Province => 'Provinsi',
            self::National => 'Nasional',
            self::International => 'Internasional',
        };
    }
}
