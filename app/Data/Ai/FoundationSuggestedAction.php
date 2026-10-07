<?php

namespace App\Data\Ai;

readonly class FoundationSuggestedAction
{
    public function __construct(
        public string $action,
        public string $label,
    ) {}

    /** @return array{action: string, label: string} */
    public function toArray(): array
    {
        return [
            'action' => $this->action,
            'label' => $this->label,
        ];
    }
}
