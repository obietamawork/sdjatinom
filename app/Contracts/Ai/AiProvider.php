<?php

namespace App\Contracts\Ai;

use App\Data\Ai\AiRequest;
use App\Data\Ai\AiResponse;

interface AiProvider
{
    /**
     * Generate a text or structured response from the AI provider.
     */
    public function generate(AiRequest $request): AiResponse;
}
