<?php

namespace App\Services\PublicTracking;

class TrackingTokenService
{
    /** Unambiguous alphabet: no 0/O or 1/I/L, so codes survive handwriting and phone dictation. */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Issue a single, human-friendly tracking code such as PPDB-K7M2-9XQ4-TH5R-A8WD.
     * The prefix names the service; the remaining characters are the secret.
     */
    public function issue(string $prefix = ''): string
    {
        $raw = '';

        for ($i = 0; $i < $this->length(); $i++) {
            $raw .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        $code = implode('-', str_split($raw, 4));

        return $prefix === '' ? $code : strtoupper($prefix).'-'.$code;
    }

    /** Hash of an issued code (separators and case are ignored). */
    public function hash(string $token): string
    {
        return hash('sha256', $this->normalize($token));
    }

    /**
     * Hash of user input. Forgiving: spaces, hyphens and case are ignored,
     * and the service prefix may be omitted.
     */
    public function lookupHash(string $input, string $prefix = ''): string
    {
        $normalized = $this->normalize($input);
        $prefix = strtoupper($prefix);

        if ($prefix !== '' && ! str_starts_with($normalized, $prefix)) {
            $normalized = $prefix.$normalized;
        }

        return hash('sha256', $normalized);
    }

    public function matches(?string $storedHash, string $token): bool
    {
        return filled($storedHash) && hash_equals($storedHash, $this->hash($token));
    }

    public function length(): int
    {
        return max(12, (int) config('tracking.token_length', 16));
    }

    private function normalize(string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($value)) ?? '';
    }
}
