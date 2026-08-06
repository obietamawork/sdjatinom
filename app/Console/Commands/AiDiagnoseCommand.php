<?php

namespace App\Console\Commands;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiRequest;
use App\Enums\AiFeature;
use App\Services\Ai\AiManager;
use Illuminate\Console\Command;

class AiDiagnoseCommand extends Command
{
    protected $signature = 'ai:diagnose
                            {--live : Perform a live OpenRouter smoke test}';

    protected $description = 'Diagnose the AI infrastructure configuration';

    public function handle(AiManager $aiManager, AiProvider $aiProvider): int
    {
        $this->info('=== AI Infrastructure Diagnostic ===');
        $this->newLine();

        // Config overview
        $enabled = config('ai.enabled', false) ? 'yes' : 'no';
        $provider = config('ai.provider', 'openrouter');
        $primaryModel = config('ai.default_model', 'nvidia/nemotron-3-ultra-550b-a55b:free');
        $fallbackModel = config('ai.fallback_model', 'deepseek/deepseek-v4-flash');
        $hasKey = ! empty(config('services.openrouter.api_key')) ? 'yes' : 'no';
        $timeout = config('ai.timeout_seconds', 20);
        $connectTimeout = config('ai.connect_timeout_seconds', 5);
        $retries = config('ai.max_retries', 1);
        $logEnabled = config('ai.logging_enabled', true) ? 'yes' : 'no';
        $logPrompts = config('ai.log_prompts', false) ? 'yes' : 'no (recommended)';
        $logResponses = config('ai.log_responses', false) ? 'yes' : 'no (recommended)';

        $this->table(['Setting', 'Value'], [
            ['AI Enabled', $enabled],
            ['Provider', $provider],
            ['Primary Model', $primaryModel],
            ['Fallback Model', $fallbackModel],
            ['API Key Configured', $hasKey],
            ['Timeout (seconds)', (string) $timeout],
            ['Connect Timeout (seconds)', (string) $connectTimeout],
            ['Max Retries', (string) $retries],
            ['Logging Enabled', $logEnabled],
            ['Log Prompts', $logPrompts],
            ['Log Responses', $logResponses],
        ]);

        $this->newLine();
        $this->info('Feature Flags:');

        foreach (AiFeature::cases() as $feature) {
            $isEnabled = config("ai.features.{$feature->value}", false);
            $status = $isEnabled ? 'enabled' : 'disabled';
            $model = config("ai.models.{$feature->value}", '');
            $modelInfo = ! empty($model) ? " (model: {$model})" : '';
            $this->line("  - {$feature->value}: {$status}{$modelInfo}");
        }

        $this->newLine();

        // Live smoke test
        if ($this->option('live')) {
            if (app()->environment('production') && ! $this->confirm('WARNING: This is a production environment. Continue with live AI test?')) {
                $this->warn('Live test cancelled.');

                return Command::SUCCESS;
            }

            $key = config('services.openrouter.api_key');
            if (empty($key)) {
                $this->error('API key not configured. Cannot perform live test.');

                return Command::FAILURE;
            }

            return $this->runLiveTest($aiManager);
        }

        return Command::SUCCESS;
    }

    private function runLiveTest(AiManager $aiManager): int
    {
        $this->info('Running live AI smoke test...');
        $this->newLine();

        try {
            $request = new AiRequest(
                feature: 'diagnostic',
                systemInstruction: 'Balas hanya dalam JSON valid.',
                userContent: 'Balas dengan JSON: {"answer": "ok", "suggested_actions": []}',
                schema: [
                    'fields' => [
                        'answer' => 'string',
                        'suggested_actions' => 'array',
                    ],
                    'required' => ['answer', 'suggested_actions'],
                ],
                temperature: 0.1,
                maxTokens: 100,
            );

            $response = $aiManager->generate($request, mode: 'fallback');

            $this->table(['Property', 'Value'], [
                ['Success', $response->success ? 'yes' : 'no'],
                ['Primary Model', config('ai.default_model', 'nvidia/nemotron-3-ultra-550b-a55b:free')],
                ['Resolved Model', $response->resolvedModel ?? $response->model ?? 'N/A'],
                ['Fallback Used', $response->fallbackUsed ? 'yes' : 'no'],
                ['Fallback Reason', $response->fallbackReason ?? 'N/A'],
                ['Structured Validation', $response->structuredData !== null ? 'passed' : 'N/A'],
                ['Suggested Actions', $response->structuredData !== null ? json_encode($response->structuredData['suggested_actions'] ?? []) : 'N/A'],
            ]);

            $this->newLine();

            if ($response->success && $response->structuredData !== null) {
                $this->info('Live smoke test PASSED.');
                $this->line('AI model is reachable and structured output validation works.');

                return Command::SUCCESS;
            }

            $this->error('Live smoke test FAILED.');
            $this->line("Error: {$response->errorCategory}");
            if ($response->fallbackUsed) {
                $this->warn("Fallback was used. Reason: {$response->fallbackReason}");
            }

            return Command::FAILURE;

        } catch (\Throwable $e) {
            $this->error('Live smoke test threw exception: '.$e->getMessage());

            return Command::FAILURE;
        }
    }
}
