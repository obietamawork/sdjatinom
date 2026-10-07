<?php

namespace App\Enums;

enum ComplaintCategory: string
{
    case Learning = 'learning';
    case Facilities = 'facilities';
    case Services = 'services';
    case Safety = 'safety';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Learning => 'Pembelajaran',
            self::Facilities => 'Sarana dan Prasarana',
            self::Services => 'Pelayanan Sekolah',
            self::Safety => 'Keamanan dan Kenyamanan',
            self::Other => 'Lainnya',
        };
    }
}
