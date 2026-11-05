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

    /**
     * What the admin should check, shown next to a failed connection test.
     */
    public function hint(): string
    {
        return match ($this) {
            self::Configuration => 'API key kosong atau ditolak OpenRouter. Periksa OPENROUTER_API_KEY di .env server.',
            self::Timeout => 'OpenRouter tidak menjawab tepat waktu. Coba lagi; jika berulang, naikkan AI_TIMEOUT_SECONDS atau ganti model.',
            self::Connection => 'Server tidak dapat menghubungi openrouter.ai. Hubungi penyedia hosting jika berulang.',
            self::RateLimited => 'Batas tercapai: batas harian situs (AI_DAILY_REQUEST_LIMIT) atau kuota/saldo OpenRouter.',
            self::ProviderError => 'Model atau OpenRouter sedang bermasalah, atau saldo habis. Periksa halaman Credits di openrouter.ai.',
            self::InvalidResponse => 'Permintaan ditolak atau model tidak mengembalikan jawaban. Periksa nama model di OPENROUTER_MODEL / AI_MODEL_* dan batas token.',
            self::StructuredValidationFailed => 'Model menjawab dengan format yang tidak sesuai. Lihat storage/logs untuk alasannya.',
            self::Disabled => 'AI dimatikan. Set AI_ENABLED=true di .env server.',
            self::Unknown => 'Lihat storage/logs untuk detail.',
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
