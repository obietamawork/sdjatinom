<?php

namespace App\Data\Ai;

/**
 * Token usage metrics from the AI provider.
 */
readonly class AiUsage
{
    public function __construct(
        public readonly ?int $promptTokens = null,
        public readonly ?int $completionTokens = null,
        public readonly ?int $totalTokens = null,
    ) {}
}
