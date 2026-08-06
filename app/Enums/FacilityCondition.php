<?php

namespace App\Enums;

enum FacilityCondition: string
{
    case Good = 'good';
    case Fair = 'fair';
    case NeedsAttention = 'needs_attention';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Baik',
            self::Fair => 'Cukup',
            self::NeedsAttention => 'Perlu Perhatian',
        };
    }
}
