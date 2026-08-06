<?php

namespace App\Enums;

enum FacilityType: string
{
    case Classroom = 'classroom';
    case Library = 'library';
    case Laboratory = 'laboratory';
    case Office = 'office';
    case Health = 'health';
    case Sanitation = 'sanitation';
    case Sports = 'sports';
    case Worship = 'worship';
    case Canteen = 'canteen';
    case Parking = 'parking';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Classroom => 'Ruang Kelas',
            self::Library => 'Perpustakaan',
            self::Laboratory => 'Laboratorium',
            self::Office => 'Ruang Kantor',
            self::Health => 'UKS / Kesehatan',
            self::Sanitation => 'Sanitasi / Toilet',
            self::Sports => 'Olahraga / Lapangan',
            self::Worship => 'Tempat Ibadah',
            self::Canteen => 'Kantin',
            self::Parking => 'Parkir',
            self::Other => 'Lainnya',
        };
    }
}
