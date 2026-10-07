<?php

namespace App\Data\Ai;

readonly class PpdbChatEntryResult
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public FoundationChatbotResponse $response,
        public array $data = [],
        public ?string $nextField = null,
        public bool $confirmed = false,
        public bool $submitted = false,
        public bool $clear = false,
    ) {}
}
