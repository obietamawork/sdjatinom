<?php

namespace App\Data\Ai;

use App\Enums\AiAction;

/**
 * Immutable request DTO for AI provider calls.
 */
readonly class AiRequest
{
    /**
     * @param  string  $feature  Feature identifier (e.g., 'school_chatbot').
     * @param  string  $systemInstruction  System-level prompt.
     * @param  string  $userContent  Primary user content.
     * @param  array<int, array{title: string, content: string}>  $context  Context blocks.
     * @param  array<string, mixed>|null  $schema  Desired JSON schema for structured output.
     * @param  AiAction[]  $allowedActions  Actions the AI may suggest.
     * @param  string|null  $model  Optional model override.
     * @param  float|null  $temperature  Optional temperature override.
     * @param  int|null  $maxTokens  Optional max tokens override.
     * @param  array<string, mixed>  $metadata  Non-sensitive metadata.
     */
    public function __construct(
        public readonly string $feature,
        public readonly string $userContent,
        public readonly string $systemInstruction = '',
        public readonly array $context = [],
        public readonly ?array $schema = null,
        public readonly array $allowedActions = [],
        public readonly ?string $model = null,
        public readonly ?float $temperature = null,
        public readonly ?int $maxTokens = null,
        public readonly array $metadata = [],
    ) {}
}
