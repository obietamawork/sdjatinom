<?php

namespace App\Services\Ai;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiRequest;
use App\Data\Ai\AiResponse;
use App\Enums\AiErrorCategory;
use App\Enums\AiFeature;
use Illuminate\Support\Facades\Log;

class AiManager
{
    public function __construct(
        private readonly AiProvider $provider,
        private readonly AiRateLimiter $rateLimiter,
        private readonly AiFallbackService $fallback,
        private readonly AiSchemaValidator $schemaValidator,
        private readonly AiUsageLogger $logger,
        private readonly AiActionRegistry $actionRegistry,
        private readonly AiSensitiveDataRedactor $redactor,
    ) {}

    /**
     * Process an AI request through the full pipeline.
     * Mode: 'fallback' returns safe error on failure (default).
     * Mode: 'throw' throws exceptions on failure.
     */
    public function generate(AiRequest $request, string $mode = 'fallback'): AiResponse
    {
        // 0. Global kill switch: AI_ENABLED=false turns every AI feature off at once.
        if (! config('ai.enabled', false)) {
            if ($mode === 'throw') {
                throw new \RuntimeException('AI is disabled (AI_ENABLED=false).');
            }

            return $this->fallback->fallback($request, AiErrorCategory::Disabled);
        }

        // Per-feature model (AI_MODEL_CHATBOT, AI_MODEL_SEARCH, ...) unless the caller chose one.
        $featureModel = config("ai.models.{$request->feature}");
        if ($request->model === null && is_string($featureModel) && $featureModel !== '') {
            $request = $request->withModel($featureModel);
        }

        // 1. Feature flag check
        $featureEnabled = config("ai.features.{$request->feature}", false);

        $providerFeatureValues = array_map(fn (AiFeature $f) => $f->value, AiFeature::providerFeatures());
        if (in_array($request->feature, $providerFeatureValues, true) && ! $featureEnabled) {
            if ($mode === 'throw') {
                throw new \RuntimeException("AI feature '{$request->feature}' is disabled.");
            }

            return $this->fallback->fallback($request, AiErrorCategory::Disabled);
        }

        // 2. Validate input limits
        $maxInputChars = (int) config('ai.max_input_characters', 12000);
        if (mb_strlen($request->userContent) > $maxInputChars) {
            return new AiResponse(
                success: false,
                textOutput: 'Input terlalu panjang. Silakan persingkat pertanyaan Anda.',
                errorCategory: $this->errorCategory('invalid_response'),
            );
        }

        // 3. Rate limit check
        try {
            $feature = AiFeature::tryFrom($request->feature);
            $rateLimitKey = $request->metadata['session_hash'] ?? $request->feature;

            if ($feature !== null) {
                $retryAfter = $this->rateLimiter->attempt($feature, $rateLimitKey);
                if ($retryAfter !== null) {
                    if ($mode === 'throw') {
                        throw new \RuntimeException('Rate limit exceeded.');
                    }

                    return new AiResponse(
                        success: false,
                        textOutput: 'Terlalu banyak permintaan. Silakan tunggu beberapa saat sebelum mencoba lagi.',
                        errorCategory: AiErrorCategory::RateLimited->value,
                    );
                }
            }
        } catch (\RuntimeException $e) {
            if ($mode === 'throw') {
                throw $e;
            }

            return $this->fallback->fallback($request, AiErrorCategory::RateLimited);
        }

        // Site-wide daily budget: bots rotating sessions or IPs cannot run up the bill.
        if (! $this->rateLimiter->attemptDaily((int) config('ai.daily_request_limit', 0))) {
            Log::warning('AI daily request limit reached; serving non-AI fallbacks until tomorrow.', [
                'feature' => $request->feature,
                'limit' => (int) config('ai.daily_request_limit', 0),
            ]);

            if ($mode === 'throw') {
                throw new \RuntimeException('AI daily request limit reached.');
            }

            return $this->fallback->fallback($request, AiErrorCategory::RateLimited);
        }

        // 4. Call provider
        $startTime = hrtime(true);
        $response = $this->provider->generate($request);
        $elapsedMs = (int) ((hrtime(true) - $startTime) / 1_000_000);

        // If provider failed, return fallback
        if (! $response->success) {
            $this->logUsage($request, $response, $elapsedMs);

            if ($mode === 'throw') {
                $cat = $response->errorCategory;
                throw new \RuntimeException('AI provider error: '.($cat ?? 'unknown'));
            }

            return $this->fallback->fallback(
                $request,
                AiErrorCategory::tryFrom($response->errorCategory ?? '') ?? AiErrorCategory::Unknown,
            );
        }

        // 5. Validate structured output if schema is provided
        if ($request->schema !== null && ! empty($response->textOutput)) {
            $schema = new AiStructuredSchema(
                fields: $request->schema['fields'] ?? [],
                required: $request->schema['required'] ?? [],
                enums: $request->schema['enums'] ?? null,
                maxLengths: $request->schema['max_lengths'] ?? null,
                maxOutputLength: $request->schema['max_output_length'] ?? null,
                defaults: $request->schema['defaults'] ?? [],
            );

            $validationResult = $this->schemaValidator->validate($response->textOutput, $schema);

            if (! $validationResult->valid) {
                $this->logUsage(
                    $request,
                    $this->asFailedResponse($response, AiErrorCategory::StructuredValidationFailed),
                    $elapsedMs,
                );

                // The validator message names fields only, never prompt or answer text.
                Log::warning('AI structured output rejected.', [
                    'feature' => $request->feature,
                    'model' => $response->resolvedModel ?? $response->model,
                    'reason' => $validationResult->error,
                ]);

                if ($mode === 'throw') {
                    throw new \RuntimeException('Structured output validation failed: '.($validationResult->error ?? 'unknown'));
                }

                return $this->fallback->fallback($request, AiErrorCategory::StructuredValidationFailed);
            }

            // Recreate response with validated structured data
            $response = new AiResponse(
                success: true,
                textOutput: $response->textOutput,
                structuredData: $validationResult->data,
                model: $response->model,
                provider: $response->provider,
                usage: $response->usage,
                finishReason: $response->finishReason,
                requestId: $response->requestId,
                fallbackUsed: $response->fallbackUsed,
                resolvedModel: $response->resolvedModel ?? $response->model,
                fallbackReason: $response->fallbackReason,
            );

            // 6. Validate actions against whitelist
            if (isset($validationResult->data['suggested_actions']) && is_array($validationResult->data['suggested_actions'])) {
                $actionResult = $this->actionRegistry->validateActionList($validationResult->data['suggested_actions']);
                if (! $actionResult['valid']) {
                    $this->logUsage(
                        $request,
                        $this->asFailedResponse($response, AiErrorCategory::StructuredValidationFailed),
                        $elapsedMs,
                    );

                    if ($mode === 'throw') {
                        throw new \RuntimeException('Action validation failed: '.($actionResult['error'] ?? 'unknown'));
                    }

                    return $this->fallback->fallback($request, AiErrorCategory::StructuredValidationFailed);
                }

                // Validate open_public_page slugs
                foreach ($validationResult->data['suggested_actions'] as $action) {
                    if (($action['action'] ?? '') === 'open_public_page') {
                        $slug = $action['params']['slug'] ?? '';
                        if (! $this->actionRegistry->validatePublicPageSlug($slug)) {
                            $this->logUsage(
                                $request,
                                $this->asFailedResponse($response, AiErrorCategory::StructuredValidationFailed),
                                $elapsedMs,
                            );

                            if ($mode === 'throw') {
                                throw new \RuntimeException("Invalid public page slug: {$slug}");
                            }

                            return $this->fallback->fallback($request, AiErrorCategory::StructuredValidationFailed);
                        }
                    }
                }
            }
        }

        // 7. Log usage
        $this->logUsage($request, $response, $elapsedMs);

        return $response;
    }

    /**
     * Log usage metrics for the request.
     */
    private function logUsage(AiRequest $request, AiResponse $response, int $elapsedMs): void
    {
        try {
            $this->logger->logFromResponse($response, [
                'request_uuid' => $request->metadata['request_uuid'] ?? null,
                'feature' => $request->feature,
                'latency_ms' => $elapsedMs,
                'retry_count' => 0,
                'requested_model' => $request->model,
                'session_hash' => $request->metadata['session_hash'] ?? null,
                'raw_prompt' => $request->userContent,
                'raw_response' => $response->textOutput,
            ]);
        } catch (\Throwable $e) {
            // Logging failure must not break the application
            Log::warning('Failed to log AI usage', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function asFailedResponse(AiResponse $response, AiErrorCategory $category): AiResponse
    {
        return new AiResponse(
            success: false,
            textOutput: $response->textOutput,
            structuredData: $response->structuredData,
            model: $response->model,
            provider: $response->provider,
            usage: $response->usage,
            finishReason: $response->finishReason,
            requestId: $response->requestId,
            errorCategory: $category->value,
            fallbackUsed: $response->fallbackUsed,
            resolvedModel: $response->resolvedModel ?? $response->model,
            fallbackReason: $category->label(),
        );
    }

    private function errorCategory(string $category): string
    {
        $cat = AiErrorCategory::tryFrom($category);

        return $cat?->value ?? AiErrorCategory::Unknown->value;
    }
}
