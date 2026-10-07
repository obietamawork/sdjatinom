<?php

namespace App\Services\PublicTracking;

use Illuminate\Support\Str;

class TrackingTokenService
{
    public function issue(): string
    {
        return Str::upper(Str::random($this->length()));
    }

    public function hash(string $token): string
    {
        return hash('sha256', Str::upper(trim($token)));
    }

    public function matches(?string $storedHash, string $token): bool
    {
        return filled($storedHash) && hash_equals($storedHash, $this->hash($token));
    }

    public function length(): int
    {
        return max(12, (int) config('tracking.token_length', 16));
    }
}
