<?php

namespace App\Data\Ai;

readonly class ComplaintChatEntryResult
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public FoundationChatbotResponse $response,
        public array $data = [],
        public ?string $nextField = null,
        public bool $confirmed = false,
        public bool $clear = false,
    ) {}
}
