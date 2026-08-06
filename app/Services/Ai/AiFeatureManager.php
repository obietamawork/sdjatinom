<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;

class AiFeatureManager
{
    /**
     * Check if a feature is enabled.
     */
    public function isEnabled(AiFeature $feature): bool
    {
        $key = "ai.features.{$feature->value}";

        return (bool) config($key, false);
    }

    /**
     * Get the list of all enabled features.
     *
     * @return AiFeature[]
     */
    public function getEnabledFeatures(): array
    {
        return array_values(array_filter(
            AiFeature::cases(),
            fn (AiFeature $feature) => $this->isEnabled($feature),
        ));
    }

    /**
     * Get the model for a specific feature.
     */
    public function getModelForFeature(AiFeature $feature): ?string
    {
        $model = config("ai.models.{$feature->value}", '');

        return ! empty($model) ? $model : null;
    }
}
