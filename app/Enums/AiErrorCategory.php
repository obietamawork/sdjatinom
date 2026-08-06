<?php

namespace App\Enums;

enum AiErrorCategory: string
{
    case Configuration = 'configuration';
    case Timeout = 'timeout';
    case Connection = 'connection';
    case RateLimited = 'rate_limited';
    case ProviderError = 'provider_error';
    case InvalidResponse = 'invalid_response';
    case StructuredValidationFailed = 'structured_validation_failed';
    case Disabled = 'disabled';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Configuration => 'Configuration Error',
            self::Timeout => 'Timeout',
            self::Connection => 'Connection Error',
            self::RateLimited => 'Rate Limited',
            self::ProviderError => 'Provider Error',
            self::InvalidResponse => 'Invalid Response',
            self::StructuredValidationFailed => 'Validation Failed',
            self::Disabled => 'Feature Disabled',
            self::Unknown => 'Unknown Error',
        };
    }

    public function isTransient(): bool
    {
        return match ($this) {
            self::Timeout, self::Connection, self::RateLimited, self::ProviderError => true,
            default => false,
        };
    }
}
