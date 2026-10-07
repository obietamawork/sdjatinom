<?php

namespace App\Enums;

enum ComplaintSubmissionType: string
{
    case Criticism = 'criticism';
    case Suggestion = 'suggestion';
    case Complaint = 'complaint';

    public function label(): string
    {
        return match ($this) {
            self::Criticism => 'Kritik',
            self::Suggestion => 'Saran',
            self::Complaint => 'Pengaduan',
        };
    }
}
