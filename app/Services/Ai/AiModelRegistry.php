<?php

namespace App\Services\Ai;

class AiModelRegistry
{
    /**
     * The project's primary model.
     */
    public const string PRIMARY_MODEL = 'nvidia/nemotron-3-ultra-550b-a55b:free';

    /**
     * The project's fallback model.
     */
    public const string FALLBACK_MODEL = 'deepseek/deepseek-v4-flash';

    /**
     * All allowed models for the application.
     *
     * @return string[]
     */
    public function getAllowedModels(): array
    {
        return [
            self::PRIMARY_MODEL,
            self::FALLBACK_MODEL,
        ];
    }

    /**
     * Check if a model is allowed.
     */
    public function isAllowed(string $model): bool
    {
        // Also check if it's configured as a feature-specific model
        $configuredModels = [
            config('ai.default_model'),
            config('ai.fallback_model'),
        ];

        foreach (config('ai.models', []) as $featureModel) {
            if (! empty($featureModel)) {
                $configuredModels[] = $featureModel;
            }
        }

        return in_array($model, array_unique(array_filter($configuredModels)), true);
    }
}
