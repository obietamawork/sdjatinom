<?php

namespace App\Data\Ai;

/**
 * Immutable response DTO from the AI provider.
 */
readonly class AiResponse
{
    /**
     * @param  bool  $success  Whether the request succeeded.
     * @param  string  $textOutput  Raw text output from provider.
     * @param  array<string, mixed>|null  $structuredData  Parsed structured data, if applicable.
     * @param  string|null  $model  The model that actually produced the response.
     * @param  string|null  $provider  The provider name.
     * @param  AiUsage|null  $usage  Token usage metrics.
     * @param  string|null  $finishReason  Finish reason from provider.
     * @param  string|null  $requestId  Provider request ID (safe, non-sensitive).
     * @param  string|null  $errorCategory  Error category if failed.
     * @param  bool  $fallbackUsed  Whether a fallback was used.
     * @param  string|null  $resolvedModel  The model that ultimately resolved the request (after fallback).
     * @param  string|null  $fallbackReason  Reason for fallback, if applicable.
     */
    public function __construct(
        public readonly bool $success,
        public readonly string $textOutput = '',
        public readonly ?array $structuredData = null,
        public readonly ?string $model = null,
        public readonly ?string $provider = null,
        public readonly ?AiUsage $usage = null,
        public readonly ?string $finishReason = null,
        public readonly ?string $requestId = null,
        public readonly ?string $errorCategory = null,
        public readonly bool $fallbackUsed = false,
        public readonly ?string $resolvedModel = null,
        public readonly ?string $fallbackReason = null,
    ) {}
}
