<?php

namespace App\Services\Ai;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiRequest;
use App\Data\Ai\AiResponse;
use App\Data\Ai\AiUsage;

class FakeAiProvider implements AiProvider
{
    /** @var array<int, AiResponse> */
    private array $queuedResponses = [];

    /** @var array<int, array{request: AiRequest, model: string|null}> */
    private array $receivedRequests = [];

    private int $callCount = 0;

    /**
     * Queue a predefined response.
     */
    public function queueResponse(AiResponse $response): void
    {
        $this->queuedResponses[] = $response;
    }

    /**
     * Queue a successful text response.
     */
    public function queueSuccess(string $text, ?string $model = null, ?AiUsage $usage = null): void
    {
        $this->queueResponse(new AiResponse(
            success: true,
            textOutput: $text,
            model: $model,
            provider: 'fake',
            usage: $usage,
            resolvedModel: $model,
        ));
    }

    /**
     * Queue a successful structured response.
     */
    public function queueStructuredSuccess(array $data, ?string $model = null): void
    {
        $this->queueResponse(new AiResponse(
            success: true,
            textOutput: json_encode($data),
            structuredData: $data,
            model: $model,
            provider: 'fake',
            resolvedModel: $model,
        ));
    }

    /**
     * Queue a timeout error.
     */
    public function queueTimeout(?string $model = null): void
    {
        $this->queueResponse(new AiResponse(
            success: false,
            errorCategory: 'timeout',
            model: $model,
            provider: 'fake',
        ));
    }

    /**
     * Queue a provider error.
     */
    public function queueProviderError(?string $model = null): void
    {
        $this->queueResponse(new AiResponse(
            success: false,
            errorCategory: 'provider_error',
            model: $model,
            provider: 'fake',
        ));
    }

    /**
     * Queue an invalid JSON response.
     */
    public function queueInvalidJson(?string $model = null): void
    {
        $this->queueResponse(new AiResponse(
            success: true,
            textOutput: 'This is not valid JSON { broken',
            model: $model,
            provider: 'fake',
        ));
    }

    /**
     * Queue an HTTP 429 rate limited response.
     */
    public function queueRateLimited(?string $model = null): void
    {
        $this->queueResponse(new AiResponse(
            success: false,
            errorCategory: 'rate_limited',
            model: $model,
            provider: 'fake',
        ));
    }

    /**
     * Generate a response. Uses queued responses in FIFO order.
     */
    public function generate(AiRequest $request): AiResponse
    {
        $this->callCount++;
        $this->receivedRequests[] = [
            'request' => $request,
            'model' => $request->model,
        ];

        if (! empty($this->queuedResponses)) {
            return array_shift($this->queuedResponses);
        }

        // Default response if no queue
        return new AiResponse(
            success: true,
            textOutput: 'Fake AI response',
            model: $request->model,
            provider: 'fake',
            resolvedModel: $request->model,
        );
    }

    /**
     * Get all received requests for assertions.
     *
     * @return array<int, array{request: AiRequest, model: string|null}>
     */
    public function getReceivedRequests(): array
    {
        return $this->receivedRequests;
    }

    /**
     * Get the number of times generate() was called.
     */
    public function getCallCount(): int
    {
        return $this->callCount;
    }

    /**
     * Get the last received request.
     */
    public function getLastRequest(): ?array
    {
        if (empty($this->receivedRequests)) {
            return null;
        }

        return $this->receivedRequests[count($this->receivedRequests) - 1];
    }

    /**
     * Assert that generate() was not called.
     */
    public function assertNoCall(): void
    {
        if ($this->callCount > 0) {
            throw new \RuntimeException('Expected no calls to AI provider, but '.$this->callCount.' were made.');
        }
    }

    /**
     * Reset state.
     */
    public function reset(): void
    {
        $this->queuedResponses = [];
        $this->receivedRequests = [];
        $this->callCount = 0;
    }
}
