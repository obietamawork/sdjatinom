<?php

namespace App\Data\Ai;

/**
 * Structured validation result from the AI response.
 */
readonly class AiStructuredResult
{
    /**
     * @param  bool  $valid  Whether the structured data passes validation.
     * @param  array<string, mixed>|null  $data  The validated structured data.
     * @param  string|null  $error  Validation error message.
     */
    public function __construct(
        public readonly bool $valid,
        public readonly ?array $data = null,
        public readonly ?string $error = null,
    ) {}
}
