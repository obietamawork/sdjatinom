<?php

namespace App\Enums;

enum PpdbDocumentType: string
{
    case FamilyCard = 'family_card';
    case BirthCertificate = 'birth_certificate';

    public function label(): string
    {
        return match ($this) {
            self::FamilyCard => 'Kartu Keluarga',
            self::BirthCertificate => 'Akta Kelahiran',
        };
    }

    public function inputName(): string
    {
        return match ($this) {
            self::FamilyCard => 'family_card',
            self::BirthCertificate => 'birth_certificate',
        };
    }
}
