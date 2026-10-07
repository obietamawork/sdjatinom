<?php

namespace App\Data\Ai;

readonly class FoundationChatbotResponse
{
    /** @param array<int, FoundationSuggestedAction> $suggestedActions */
    public function __construct(
        public string $answer,
        public string $state,
        public array $suggestedActions,
        public bool $fallbackUsed = false,
        public ?string $fallbackReason = null,
        public ?string $redirectUrl = null,
        public ?string $redirectLabel = null,
        public string $inputType = 'text',
        public ?string $inputName = null,
        public ?string $inputAccept = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'answer' => $this->answer,
            'state' => $this->state,
            'suggested_actions' => array_map(
                fn (FoundationSuggestedAction $action) => $action->toArray(),
                $this->suggestedActions,
            ),
            'fallback_used' => $this->fallbackUsed,
            'fallback_reason' => $this->fallbackReason,
            'redirect_url' => $this->redirectUrl,
            'redirect_label' => $this->redirectLabel,
            'input_type' => $this->inputType,
            'input_name' => $this->inputName,
            'input_accept' => $this->inputAccept,
        ];
    }
}
