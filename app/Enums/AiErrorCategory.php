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
            self::Configuration => 'Kesalahan Konfigurasi',
            self::Timeout => 'Waktu Habis',
            self::Connection => 'Gangguan Koneksi',
            self::RateLimited => 'Batas Penggunaan Tercapai',
            self::ProviderError => 'Gangguan Penyedia AI',
            self::InvalidResponse => 'Respons Tidak Valid',
            self::StructuredValidationFailed => 'Validasi Respons Gagal',
            self::Disabled => 'Fitur Dinonaktifkan',
            self::Unknown => 'Kesalahan Tidak Dikenal',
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
