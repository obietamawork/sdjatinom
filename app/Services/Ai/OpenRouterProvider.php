<?php

namespace App\Services\Ai;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiRequest;
use App\Data\Ai\AiResponse;
use App\Data\Ai\AiUsage;
use App\Enums\AiErrorCategory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

class OpenRouterProvider implements AiProvider
{
    /**
     * Generate a response from the OpenRouter API.
     */
    public function generate(AiRequest $request): AiResponse
    {
        $apiKey = config('services.openrouter.api_key');

        if (empty($apiKey)) {
            return new AiResponse(
                success: false,
                errorCategory: AiErrorCategory::Configuration->value,
                fallbackUsed: false,
                textOutput: '',
            );
        }

        $baseUrl = rtrim((string) config('ai.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/');
        $timeout = (int) config('ai.timeout_seconds', 20);
        $connectTimeout = (int) config('ai.connect_timeout_seconds', 5);
        $maxRetries = (int) config('ai.max_retries', 1);
        $retryDelayMs = (int) config('ai.retry_delay_ms', 300);
        $primaryModel = config('ai.default_model');
        $fallbackModelConfig = config('ai.fallback_model');
        $defaultTemperature = (float) config('ai.temperature', 0.2);
        $defaultMaxTokens = (int) config('ai.max_output_tokens', 1200);

        $model = $request->model ?? $primaryModel;
        $resolvedModel = $model;
        $fallbackUsed = false;
        $fallbackReason = null;
        $retryCount = 0;

        // Try primary model with retries
        $result = $this->attemptRequest(
            $apiKey, $baseUrl, $timeout, $connectTimeout,
            $maxRetries, $retryDelayMs, $defaultTemperature, $defaultMaxTokens,
            $model, $request, $retryCount,
        );

        // If primary failed and eligible for fallback, try fallback model
        if (! $result['response']->success && $this->shouldFallback($result['response'])) {
            $fallbackModel = $fallbackModelConfig;
            if (! empty($fallbackModel) && $fallbackModel !== $model) {
                $fallbackUsed = true;
                $fallbackReason = 'primary_model_failed';
                $resolvedModel = $fallbackModel;

                $result = $this->attemptRequest(
                    $apiKey, $baseUrl, $timeout, $connectTimeout,
                    $maxRetries, $retryDelayMs, $defaultTemperature, $defaultMaxTokens,
                    $fallbackModel, $request, $retryCount, true,
                );
            }
        }

        $response = $result['response'];

        return new AiResponse(
            success: $response->success,
            textOutput: $response->textOutput,
            structuredData: $response->structuredData,
            model: $response->model,
            provider: $response->provider ?? 'openrouter',
            usage: $response->usage,
            finishReason: $response->finishReason,
            requestId: $response->requestId,
            errorCategory: $response->errorCategory,
            fallbackUsed: $fallbackUsed,
            resolvedModel: $resolvedModel,
            fallbackReason: $fallbackReason,
        );
    }

    /**
     * Attempt a single request (with retries).
     *
     * @return array{response: AiResponse, retry_count: int}
     */
    private function attemptRequest(
        string $apiKey,
        string $baseUrl,
        int $timeout,
        int $connectTimeout,
        int $maxRetries,
        int $retryDelayMs,
        float $defaultTemperature,
        int $defaultMaxTokens,
        string $model,
        AiRequest $request,
        int &$retryCount,
        bool $isFallbackAttempt = false,
    ): array {
        $attempts = 0;
        $maxAttempts = $isFallbackAttempt ? 1 : (1 + $maxRetries);
        $lastResponse = null;

        while ($attempts < $maxAttempts) {
            if ($attempts > 0) {
                $retryCount++;
                usleep($retryDelayMs * 1000);
            }

            $attempts++;
            $lastResponse = $this->sendRequest($apiKey, $baseUrl, $timeout, $connectTimeout, $defaultTemperature, $defaultMaxTokens, $model, $request);

            if ($lastResponse->success) {
                break;
            }

            $errorCategory = $lastResponse->errorCategory;
            if (! in_array($errorCategory, [
                AiErrorCategory::Timeout->value,
                AiErrorCategory::Connection->value,
                AiErrorCategory::RateLimited->value,
                AiErrorCategory::ProviderError->value,
            ], true)) {
                break;
            }
        }

        return [
            'response' => $lastResponse ?? new AiResponse(
                success: false,
                errorCategory: AiErrorCategory::Unknown->value,
                fallbackUsed: false,
            ),
            'retry_count' => $retryCount,
        ];
    }

    /**
     * Send a single HTTP request to OpenRouter.
     */
    private function sendRequest(
        string $apiKey,
        string $baseUrl,
        int $timeout,
        int $connectTimeout,
        float $defaultTemperature,
        int $defaultMaxTokens,
        string $model,
        AiRequest $request,
    ): AiResponse {
        $startTime = hrtime(true);

        try {
            $messages = $this->buildMessages($request);

            $payload = [
                'model' => $model,
                'messages' => $messages,
                'temperature' => $request->temperature ?? $defaultTemperature,
                'max_tokens' => $request->maxTokens ?? $defaultMaxTokens,
            ];

            // Reasoning ("thinking") models spend tokens and seconds before answering.
            // Grounded school Q&A does not need it: off by default, AI_REASONING_ENABLED=true restores it.
            if (! config('ai.reasoning_enabled', false)) {
                $payload['reasoning'] = ['enabled' => false];
            }

            $httpResponse = Http::withHeaders([
                'Authorization' => 'Bearer '.$apiKey,
                'Content-Type' => 'application/json',
            ])
                ->timeout($timeout)
                ->connectTimeout($connectTimeout)
                ->withOptions([
                    'http_errors' => false,
                ])
                ->post($baseUrl.'/chat/completions', $payload);

            $statusCode = $httpResponse->status();
            $body = $httpResponse->body();

            if ($statusCode === 401 || $statusCode === 403) {
                return new AiResponse(
                    success: false,
                    errorCategory: AiErrorCategory::Configuration->value,
                    model: $model,
                    provider: 'openrouter',
                );
            }

            if ($statusCode === 429) {
                return new AiResponse(
                    success: false,
                    errorCategory: AiErrorCategory::RateLimited->value,
                    model: $model,
                    provider: 'openrouter',
                );
            }

            if (in_array($statusCode, [502, 503, 504], true)) {
                return new AiResponse(
                    success: false,
                    errorCategory: AiErrorCategory::ProviderError->value,
                    model: $model,
                    provider: 'openrouter',
                );
            }

            if ($statusCode === 400) {
                return new AiResponse(
                    success: false,
                    errorCategory: AiErrorCategory::InvalidResponse->value,
                    model: $model,
                    provider: 'openrouter',
                );
            }

            if ($statusCode !== 200) {
                return new AiResponse(
                    success: false,
                    errorCategory: AiErrorCategory::ProviderError->value,
                    model: $model,
                    provider: 'openrouter',
                );
            }

            $data = json_decode($body, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! isset($data['choices'][0]['message']['content'])) {
                return new AiResponse(
                    success: false,
                    errorCategory: AiErrorCategory::InvalidResponse->value,
                    model: $model,
                    provider: 'openrouter',
                );
            }

            $content = $data['choices'][0]['message']['content'];
            $finishReason = $data['choices'][0]['finish_reason'] ?? null;
            $requestId = $data['id'] ?? null;

            $usage = null;
            if (isset($data['usage'])) {
                $usage = new AiUsage(
                    promptTokens: $data['usage']['prompt_tokens'] ?? null,
                    completionTokens: $data['usage']['completion_tokens'] ?? null,
                    totalTokens: $data['usage']['total_tokens'] ?? null,
                );
            }

            return new AiResponse(
                success: true,
                textOutput: $content,
                model: $data['model'] ?? $model,
                provider: 'openrouter',
                usage: $usage,
                finishReason: $finishReason,
                requestId: $requestId,
                resolvedModel: $model,
            );
        } catch (ConnectionException $e) {
            return new AiResponse(
                success: false,
                errorCategory: AiErrorCategory::Connection->value,
                model: $model,
                provider: 'openrouter',
            );
        } catch (Throwable $e) {
            if (str_contains($e->getMessage(), 'timeout') || $e instanceof RequestException) {
                return new AiResponse(
                    success: false,
                    errorCategory: AiErrorCategory::Timeout->value,
                    model: $model,
                    provider: 'openrouter',
                );
            }

            return new AiResponse(
                success: false,
                errorCategory: AiErrorCategory::Unknown->value,
                model: $model,
                provider: 'openrouter',
            );
        }
    }

    /**
     * Build messages array for the OpenRouter API.
     */
    private function buildMessages(AiRequest $request): array
    {
        $messages = [];

        if (! empty($request->systemInstruction)) {
            $messages[] = [
                'role' => 'system',
                'content' => $request->systemInstruction,
            ];
        }

        foreach ($request->context as $i => $block) {
            $messages[] = [
                'role' => 'system',
                'content' => "[Context {$i}]: {$block['title']}\n{$block['content']}",
            ];
        }

        if ($request->schema !== null) {
            $messages[] = [
                'role' => 'system',
                'content' => $this->schemaInstruction($request->schema),
            ];
        }

        // Earlier turns let the model resolve follow-ups ("di mana letaknya?").
        foreach ($request->history as $turn) {
            if (in_array($turn['role'] ?? null, ['user', 'assistant'], true) && ($turn['content'] ?? '') !== '') {
                $messages[] = ['role' => $turn['role'], 'content' => $turn['content']];
            }
        }

        if (! empty($request->userContent)) {
            $messages[] = [
                'role' => 'user',
                'content' => $request->userContent,
            ];
        }

        return $messages;
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private function schemaInstruction(array $schema): string
    {
        $fields = $schema['fields'] ?? [];
        $required = $schema['required'] ?? [];
        $defaults = $schema['defaults'] ?? [];

        $lines = [
            'Format jawaban wajib berupa satu objek JSON valid tanpa markdown, tanpa komentar, dan tanpa teks pembuka/penutup.',
        ];

        if ($fields !== []) {
            $lines[] = 'Field dan tipe yang diizinkan: '.collect($fields)
                ->map(fn (string $type, string $field) => "{$field}: {$type}")
                ->implode(', ').'.';
        }

        if ($required !== []) {
            $lines[] = 'Field wajib: '.implode(', ', $required).'.';
        }

        // State every rule the validator enforces, so a correct answer is not rejected.
        foreach ($schema['enums'] ?? [] as $field => $allowed) {
            $lines[] = "Nilai {$field} wajib salah satu dari (tulis persis, huruf kecil): ".implode(', ', $allowed).'.';
        }

        foreach ($schema['max_lengths'] ?? [] as $field => $maxLength) {
            $lines[] = "Panjang {$field} maksimal {$maxLength} karakter.";
        }

        if ($defaults !== []) {
            $lines[] = 'Jika tidak ada isi untuk field array seperti suggested_actions, sources, atau warnings, gunakan array kosong [].';
        }

        if (isset($fields['suggested_actions'])) {
            $lines[] = 'suggested_actions harus berupa array objek dengan bentuk {"action": "nama_aksi", "params": {}} — bukan array teks biasa. Jika ragu, gunakan array kosong [].';
        }

        return implode("\n", $lines);
    }

    /**
     * Determine whether a failed response should trigger fallback to the fallback model.
     */
    private function shouldFallback(AiResponse $response): bool
    {
        if ($response->success) {
            return false;
        }

        return in_array($response->errorCategory, [
            AiErrorCategory::Timeout->value,
            AiErrorCategory::Connection->value,
            AiErrorCategory::RateLimited->value,
            AiErrorCategory::ProviderError->value,
        ], true);
    }
}
