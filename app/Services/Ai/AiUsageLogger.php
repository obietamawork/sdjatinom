<?php

namespace App\Services\Ai;

use App\Data\Ai\AiResponse;
use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiUsageLogger
{
    public function __construct(
        private readonly AiSensitiveDataRedactor $redactor,
    ) {}

    /**
     * Log usage metrics after an AI request completes.
     *
     * @param  array{
     *     feature: string,
     *     provider?: string|null,
     *     model?: string|null,
     *     status: string,
     *     error_category?: string|null,
     *     input_characters?: int|null,
     *     output_characters?: int|null,
     *     latency_ms?: int|null,
     *     retry_count?: int,
     *     fallback_used?: bool,
     *     requested_model?: string|null,
     *     resolved_model?: string|null,
     *     session_hash?: string|null,
     *     raw_prompt?: string|null,
     *     raw_response?: string|null,
     * }  $data
     */
    public function log(array $data): AiUsageLog
    {
        $record = AiUsageLog::create([
            'request_uuid' => $data['request_uuid'] ?? (string) Str::uuid(),
            'feature' => $data['feature'],
            'provider' => $data['provider'] ?? null,
            'model' => $data['model'] ?? null,
            'status' => $data['status'],
            'error_category' => $data['error_category'] ?? null,
            'input_characters' => $data['input_characters'] ?? null,
            'output_characters' => $data['output_characters'] ?? null,
            'prompt_tokens' => $data['prompt_tokens'] ?? null,
            'completion_tokens' => $data['completion_tokens'] ?? null,
            'total_tokens' => $data['total_tokens'] ?? null,
            'latency_ms' => $data['latency_ms'] ?? null,
            'retry_count' => $data['retry_count'] ?? 0,
            'fallback_used' => $data['fallback_used'] ?? false,
            'requested_model' => $data['requested_model'] ?? null,
            'resolved_model' => $data['resolved_model'] ?? null,
            'user_id' => $this->currentUserId(),
            'session_hash' => $data['session_hash'] ?? null,
        ]);

        // Log to system log (redacted) only if logging is enabled
        if (config('ai.logging_enabled', true)) {
            Log::info('AI request logged', [
                'request_uuid' => $record->request_uuid,
                'feature' => $record->feature,
                'status' => $record->status,
                'latency_ms' => $record->latency_ms,
                'fallback_used' => $record->fallback_used,
            ]);
        }

        return $record;
    }

    /**
     * Log a usage entry from an AI response and request metadata.
     */
    public function logFromResponse(
        AiResponse $response,
        array $metadata,
    ): AiUsageLog {
        $logData = [
            'request_uuid' => $metadata['request_uuid'] ?? (string) Str::uuid(),
            'feature' => $metadata['feature'] ?? 'unknown',
            'provider' => $response->provider ?? config('ai.provider'),
            'model' => $response->resolvedModel ?? $response->model,
            'status' => $response->success ? 'success' : 'error',
            'error_category' => $response->errorCategory,
            'output_characters' => mb_strlen($response->textOutput),
            'latency_ms' => $metadata['latency_ms'] ?? null,
            'retry_count' => $metadata['retry_count'] ?? 0,
            'fallback_used' => $response->fallbackUsed,
            'requested_model' => $metadata['requested_model'] ?? null,
            'resolved_model' => $response->resolvedModel ?? $response->model,
            'session_hash' => $metadata['session_hash'] ?? null,
        ];

        if ($response->usage !== null) {
            $logData['prompt_tokens'] = $response->usage->promptTokens;
            $logData['completion_tokens'] = $response->usage->completionTokens;
            $logData['total_tokens'] = $response->usage->totalTokens;
        }

        // Log raw prompt/response only if explicitly configured AND redacted
        $logPrompt = config('ai.log_prompts', false);
        $logResponse = config('ai.log_responses', false);

        // We don't store raw data in the DB — only in system log if configured
        if ($logPrompt && isset($metadata['raw_prompt'])) {
            Log::debug('AI prompt (redacted)', [
                'request_uuid' => $logData['request_uuid'],
                'prompt' => $this->redactor->redact($metadata['raw_prompt']),
            ]);
        }

        if ($logResponse && ! empty($response->textOutput)) {
            Log::debug('AI response (redacted)', [
                'request_uuid' => $logData['request_uuid'],
                'response' => $this->redactor->redact($response->textOutput),
            ]);
        }

        return $this->log($logData);
    }

    private function currentUserId(): ?int
    {
        $userId = Auth::id();

        if (! is_int($userId) && ! ctype_digit((string) $userId)) {
            return null;
        }

        $userId = (int) $userId;

        return User::query()->whereKey($userId)->exists() ? $userId : null;
    }
}
