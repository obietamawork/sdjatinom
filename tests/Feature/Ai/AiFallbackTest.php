<?php

namespace Tests\Feature\Ai;

use App\Data\Ai\AiRequest;
use App\Enums\AiErrorCategory;
use App\Services\Ai\AiFallbackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiFallbackTest extends TestCase
{
    use RefreshDatabase;

    private AiFallbackService $fallback;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fallback = $this->app->make(AiFallbackService::class);
    }

    public function test_disabled_fallback_message(): void
    {
        $request = new AiRequest(feature: 'school_chatbot', userContent: 'Test');
        $response = $this->fallback->fallback($request, AiErrorCategory::Disabled);

        $this->assertFalse($response->success);
        $this->assertStringContainsString('tidak diaktifkan', $response->textOutput);
    }

    public function test_timeout_fallback_message(): void
    {
        $request = new AiRequest(feature: 'school_chatbot', userContent: 'Test');
        $response = $this->fallback->fallback($request, AiErrorCategory::Timeout);

        $this->assertFalse($response->success);
        $this->assertStringContainsString('lambat', $response->textOutput);
    }

    public function test_provider_error_fallback_message(): void
    {
        $request = new AiRequest(feature: 'school_chatbot', userContent: 'Test');
        $response = $this->fallback->fallback($request, AiErrorCategory::ProviderError);

        $this->assertFalse($response->success);
        $this->assertStringContainsString('tidak tersedia', $response->textOutput);
    }

    public function test_rate_limited_fallback_message(): void
    {
        $request = new AiRequest(feature: 'school_chatbot', userContent: 'Test');
        $response = $this->fallback->fallback($request, AiErrorCategory::RateLimited);

        $this->assertFalse($response->success);
        $this->assertStringContainsString('Terlalu banyak', $response->textOutput);
    }

    public function test_validation_failed_fallback_message(): void
    {
        $request = new AiRequest(feature: 'school_chatbot', userContent: 'Test');
        $response = $this->fallback->fallback($request, AiErrorCategory::StructuredValidationFailed);

        $this->assertFalse($response->success);
        $this->assertStringContainsString('tidak dapat digunakan', $response->textOutput);
    }

    public function test_connection_error_fallback(): void
    {
        $request = new AiRequest(feature: 'school_chatbot', userContent: 'Test');
        $response = $this->fallback->fallback($request, AiErrorCategory::Connection);

        $this->assertFalse($response->success);
        $this->assertStringContainsString('tidak tersedia', $response->textOutput);
    }

    public function test_configuration_error_fallback(): void
    {
        $request = new AiRequest(feature: 'school_chatbot', userContent: 'Test');
        $response = $this->fallback->fallback($request, AiErrorCategory::Configuration);

        $this->assertFalse($response->success);
        $this->assertStringContainsString('belum dikonfigurasi', $response->textOutput);
    }

    public function test_fallback_sets_correct_flags(): void
    {
        $request = new AiRequest(feature: 'school_chatbot', userContent: 'Test');
        $response = $this->fallback->fallback($request, AiErrorCategory::Timeout);

        $this->assertTrue($response->fallbackUsed);
        $this->assertEquals('timeout', $response->errorCategory);
        $this->assertNotNull($response->fallbackReason);
    }

    public function test_fallback_uses_bahasa_indonesia(): void
    {
        $request = new AiRequest(feature: 'school_chatbot', userContent: 'Test');
        $response = $this->fallback->fallback($request, AiErrorCategory::Disabled);

        $this->assertStringContainsString('Fitur', $response->textOutput);
    }

    public function test_fallback_does_not_show_exception_details(): void
    {
        $request = new AiRequest(feature: 'school_chatbot', userContent: 'Test');

        // Test all common error categories
        $categories = [
            AiErrorCategory::Timeout,
            AiErrorCategory::ProviderError,
            AiErrorCategory::Disabled,
            AiErrorCategory::Unknown,
        ];

        foreach ($categories as $category) {
            $response = $this->fallback->fallback($request, $category);
            $this->assertStringNotContainsString('Exception', $response->textOutput);
            $this->assertStringNotContainsString('error', $response->textOutput);
        }
    }
}
