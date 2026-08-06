<?php

namespace App\Providers;

use App\Contracts\Ai\AiProvider;
use App\Services\Ai\AiActionRegistry;
use App\Services\Ai\AiFallbackService;
use App\Services\Ai\AiManager;
use App\Services\Ai\AiRateLimiter;
use App\Services\Ai\AiSchemaValidator;
use App\Services\Ai\AiSensitiveDataRedactor;
use App\Services\Ai\AiUsageLogger;
use App\Services\Ai\FakeAiProvider;
use App\Services\Ai\OpenRouterProvider;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    /**
     * Register AI services.
     */
    public function register(): void
    {
        // Bind the AI provider based on configuration
        $this->app->bind(AiProvider::class, function ($app) {
            $provider = config('ai.provider', 'openrouter');

            if ($provider === 'fake' || $app->environment('testing')) {
                return $app->make(FakeAiProvider::class);
            }

            return $app->make(OpenRouterProvider::class);
        });

        $this->app->singleton(AiActionRegistry::class);
        $this->app->singleton(AiFallbackService::class);
        $this->app->singleton(AiRateLimiter::class);
        $this->app->singleton(AiSchemaValidator::class);
        $this->app->singleton(AiSensitiveDataRedactor::class);
        $this->app->singleton(FakeAiProvider::class);

        $this->app->singleton(AiUsageLogger::class, function ($app) {
            return new AiUsageLogger($app->make(AiSensitiveDataRedactor::class));
        });

        $this->app->singleton(AiManager::class, function ($app) {
            return new AiManager(
                provider: $app->make(AiProvider::class),
                rateLimiter: $app->make(AiRateLimiter::class),
                fallback: $app->make(AiFallbackService::class),
                schemaValidator: $app->make(AiSchemaValidator::class),
                logger: $app->make(AiUsageLogger::class),
                actionRegistry: $app->make(AiActionRegistry::class),
                redactor: $app->make(AiSensitiveDataRedactor::class),
            );
        });
    }

    /**
     * Bootstrap AI services.
     */
    public function boot(): void
    {
        //
    }
}
