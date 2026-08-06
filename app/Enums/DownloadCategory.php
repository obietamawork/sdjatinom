<?php

namespace App\Enums;

enum DownloadCategory: string
{
    case Form = 'form';
    case Guide = 'guide';
    case Schedule = 'schedule';
    case Circular = 'circular';
    case Policy = 'policy';
    case Report = 'report';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Form => 'Formulir',
            self::Guide => 'Panduan',
            self::Schedule => 'Jadwal',
            self::Circular => 'Surat Edaran',
            self::Policy => 'Kebijakan atau Tata Tertib',
            self::Report => 'Laporan',
            self::Other => 'Lainnya',
        };
    }
}
