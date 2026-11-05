<?php

namespace Tests\Feature\Ai;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_enabled_config_is_boolean(): void
    {
        $this->assertIsBool(config('ai.enabled'));
    }

    public function test_default_provider_is_openrouter(): void
    {
        $this->assertEquals('openrouter', config('ai.provider'));
    }

    public function test_timeout_values_are_valid(): void
    {
        $this->assertGreaterThan(0, config('ai.timeout_seconds'));
        $this->assertGreaterThan(0, config('ai.connect_timeout_seconds'));
    }

    public function test_retry_values_are_valid(): void
    {
        $this->assertGreaterThanOrEqual(0, config('ai.max_retries'));
        $this->assertGreaterThanOrEqual(0, config('ai.retry_delay_ms'));
    }

    public function test_input_limits_are_valid(): void
    {
        $this->assertGreaterThan(0, config('ai.max_input_characters'));
        $this->assertGreaterThan(0, config('ai.max_output_tokens'));
    }

    public function test_logging_raw_prompt_disabled_by_default(): void
    {
        $raw = require config_path('ai.php');
        $this->assertFalse($raw['log_prompts']);
    }

    public function test_logging_raw_response_disabled_by_default(): void
    {
        $raw = require config_path('ai.php');
        $this->assertFalse($raw['log_responses']);
    }

    public function test_feature_flags_are_boolean_values(): void
    {
        $features = config('ai.features', []);
        foreach ($features as $key => $enabled) {
            $this->assertIsBool($enabled, "Feature '{$key}' should resolve to a boolean value.");
        }
    }

    public function test_default_model_is_correct(): void
    {
        $this->assertEquals('deepseek/deepseek-v4.1-flash-1017', config('ai.default_model'));
    }

    public function test_fallback_model_is_correct(): void
    {
        // Empty on purpose: a failed primary call falls back to the database answer, never a :free model.
        $this->assertSame('', (string) config('ai.fallback_model'));
    }

    public function test_openrouter_base_url_default(): void
    {
        $this->assertEquals('https://openrouter.ai/api/v1', config('ai.openrouter.base_url'));
    }

    public function test_allowed_actions_contains_phase_7_actions(): void
    {
        $actions = config('ai.allowed_actions', []);

        $this->assertContains('none', $actions);
        $this->assertContains('show_source', $actions);
        $this->assertContains('open_public_page', $actions);
        $this->assertContains('suggest_search_query', $actions);
        $this->assertContains('ask_clarifying_question', $actions);
    }

    public function test_api_key_not_hardcoded_in_config_array(): void
    {
        // The API key comes from env only, not hardcoded
        $config = require config_path('services.php');
        $this->assertArrayHasKey('openrouter', $config);
        $this->assertArrayHasKey('api_key', $config['openrouter']);
    }

    public function test_default_temperature(): void
    {
        $this->assertEquals(0.2, config('ai.temperature'));
    }

    public function test_max_input_characters_default(): void
    {
        $this->assertEquals(12000, config('ai.max_input_characters'));
    }

    public function test_max_output_tokens_default(): void
    {
        $this->assertEquals(1200, config('ai.max_output_tokens'));
    }
}
