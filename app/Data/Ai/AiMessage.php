<?php

namespace App\Data\Ai;

/**
 * Represents a single message in the conversation.
 */
readonly class AiMessage
{
    public function __construct(
        public string $role,
        public string $content,
    ) {}
}
