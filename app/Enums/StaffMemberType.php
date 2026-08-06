<?php

namespace App\Enums;

enum StaffMemberType: string
{
    case Teacher = 'teacher';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Teacher => 'Guru',
            self::Staff => 'Tenaga Kependidikan',
        };
    }
}
