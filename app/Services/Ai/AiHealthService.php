<?php

namespace App\Services\Ai;

use App\Data\Ai\AiRequest;
use App\Enums\AiErrorCategory;
use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Operational view of the AI integration for the admin panel: configuration,
 * today's budget, recent failures, and a one-click live connection test.
 */
class AiHealthService
{
    public function __construct(private readonly AiManager $ai) {}

    /**
     * @return array{enabled: bool, key_configured: bool, healthy: bool, default_model: string, models: array<string, string>, daily_limit: int, used_today: int, last_24h: array{total: int, success: int, error: int}, last_error: ?array{label: string, at: string}}
     */
    public function status(): array
    {
        $since = now()->subDay();
        $recent = AiUsageLog::query()->where('created_at', '>=', $since);
        $lastError = AiUsageLog::query()->where('status', 'error')->latest()->first();
        $defaultModel = (string) config('ai.default_model');

        $status = [
            'enabled' => (bool) config('ai.enabled', false),
            'key_configured' => filled(config('services.openrouter.api_key')),
            'default_model' => $defaultModel,
            'models' => collect([AiFeature::SchoolChatbot, AiFeature::AiSearch, AiFeature::ContentAssistant, AiFeature::PpdbChatbotFoundation, AiFeature::ComplaintChatbotFoundation])
                ->mapWithKeys(fn (AiFeature $feature) => [$feature->value => (string) (config("ai.models.{$feature->value}") ?: $defaultModel)])
                ->all(),
            'daily_limit' => (int) config('ai.daily_request_limit', 0),
            'used_today' => RateLimiter::attempts('ai:daily:'.now()->toDateString()),
            'last_24h' => [
                'total' => (clone $recent)->count(),
                'success' => (clone $recent)->where('status', 'success')->count(),
                'error' => (clone $recent)->where('status', 'error')->count(),
            ],
            'last_error' => $lastError ? [
                'label' => $lastError->errorLabel() ?? 'Error',
                'at' => $lastError->created_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm'),
            ] : null,
        ];

        // Healthy: switched on, has a key, and most recent calls succeed.
        $status['healthy'] = $status['enabled']
            && $status['key_configured']
            && ($status['last_24h']['total'] === 0 || $status['last_24h']['success'] >= $status['last_24h']['error']);

        return $status;
    }

    /**
     * One small real request through the full pipeline (limits, validation, logging).
     *
     * @return array{ok: bool, message: string}
     */
    public function probe(): array
    {
        $startedAt = hrtime(true);

        $response = $this->ai->generate(new AiRequest(
            feature: 'diagnostic',
            userContent: 'Tes koneksi. Balas dengan answer berisi "OK".',
            systemInstruction: 'Ini tes koneksi sistem. Balas hanya JSON valid sesuai schema.',
            schema: ['fields' => ['answer' => 'string'], 'required' => ['answer']],
            // Generous: a reasoning model given 20 tokens returned no content at all.
            maxTokens: 300,
            metadata: ['session_hash' => 'admin-diagnostic'],
        ));

        $seconds = number_format((hrtime(true) - $startedAt) / 1e9, 1, ',', '.');

        if ($response->success) {
            $model = $response->resolvedModel ?? $response->model ?? config('ai.default_model');

            return ['ok' => true, 'message' => "Koneksi AI berhasil dengan model {$model} dalam {$seconds} detik."];
        }

        $category = AiErrorCategory::tryFrom((string) $response->errorCategory) ?? AiErrorCategory::Unknown;

        return ['ok' => false, 'message' => "Koneksi AI gagal: {$category->label()}. {$category->hint()}"];
    }
}
