<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use Illuminate\Support\Facades\RateLimiter;

class AiRateLimiter
{
    /**
     * Build a rate limiter key for a given feature and identifier.
     */
    public function key(AiFeature $feature, string $identifier): string
    {
        return "ai:{$feature->value}:{$identifier}";
    }

    /**
     * Check if the request is allowed. Returns null if allowed,
     * or the retry-after seconds if rate-limited.
     */
    public function attempt(AiFeature $feature, string $identifier): ?int
    {
        $config = config("ai.rate_limits.{$feature->value}", [
            'max_attempts' => 10,
            'decay_minutes' => 1,
        ]);

        $key = $this->key($feature, $identifier);
        $maxAttempts = $config['max_attempts'];
        $decaySeconds = $config['decay_minutes'] * 60;

        $executed = RateLimiter::attempt(
            $key,
            $maxAttempts,
            fn () => null,
            $decaySeconds,
        );

        if (! $executed) {
            $seconds = RateLimiter::availableIn($key);

            return (int) ceil($seconds);
        }

        return null;
    }

    /**
     * Count one provider call against the site-wide daily budget.
     * Returns false once today's limit is reached; a limit of 0 disables the cap.
     */
    public function attemptDaily(int $limit): bool
    {
        if ($limit <= 0) {
            return true;
        }

        return RateLimiter::attempt('ai:daily:'.now()->toDateString(), $limit, fn () => null, 86400);
    }

    /**
     * Get the remaining attempts for a given feature and identifier.
     */
    public function remaining(AiFeature $feature, string $identifier): int
    {
        $key = $this->key($feature, $identifier);

        return RateLimiter::remaining($key, config("ai.rate_limits.{$feature->value}.max_attempts", 10));
    }

    /**
     * Clear the rate limiter for a given feature and identifier.
     */
    public function clear(AiFeature $feature, string $identifier): void
    {
        $key = $this->key($feature, $identifier);

        RateLimiter::clear($key);
    }
}
