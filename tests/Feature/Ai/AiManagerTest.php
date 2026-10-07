<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiRequest;
use App\Data\Ai\AiResponse;
use App\Data\Ai\AiUsage;
use App\Services\Ai\AiManager;
use App\Services\Ai\FakeAiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AiManagerTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiProvider $fake;

    private AiManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fake = new FakeAiProvider;
        App::instance(AiProvider::class, $this->fake);

        $this->manager = App::make(AiManager::class);
    }

    public function test_disabled_feature_does_not_call_provider(): void
    {
        Config::set('ai.features.school_chatbot', false);

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Halo',
        );

        $response = $this->manager->generate($request);

        $this->assertFalse($response->success);
        $this->assertEquals(0, $this->fake->getCallCount());
    }

    public function test_enabled_feature_calls_provider(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $this->fake->queueSuccess('Halo, ada yang bisa dibantu?');

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Halo',
        );

        $response = $this->manager->generate($request);

        $this->assertTrue($response->success);
        $this->assertEquals(1, $this->fake->getCallCount());
    }

    public function test_input_too_long_returns_error(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: str_repeat('A', 20000),
        );

        $response = $this->manager->generate($request);

        $this->assertFalse($response->success);
        $this->assertEquals(0, $this->fake->getCallCount());
    }

    public function test_provider_timeout_returns_fallback(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $this->fake->queueTimeout();

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Halo',
        );

        $response = $this->manager->generate($request);

        $this->assertFalse($response->success);
        $this->assertTrue($response->fallbackUsed);
    }

    public function test_provider_error_returns_fallback(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $this->fake->queueProviderError();

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Halo',
        );

        $response = $this->manager->generate($request);

        $this->assertFalse($response->success);
        $this->assertTrue($response->fallbackUsed);
    }

    public function test_invalid_structured_output_returns_fallback(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $this->fake->queueInvalidJson();

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Test',
            schema: [
                'fields' => ['answer' => 'string'],
                'required' => ['answer'],
            ],
        );

        $response = $this->manager->generate($request);

        $this->assertFalse($response->success);
        $this->assertTrue($response->fallbackUsed);
    }

    public function test_success_returns_response_with_no_fallback(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $this->fake->queueStructuredSuccess([
            'answer' => 'School info',
            'suggested_actions' => [],
        ]);

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Info sekolah',
            schema: [
                'fields' => ['answer' => 'string', 'suggested_actions' => 'array'],
                'required' => ['answer', 'suggested_actions'],
            ],
        );

        $response = $this->manager->generate($request);

        $this->assertTrue($response->success);
        $this->assertFalse($response->fallbackUsed);
        $this->assertNotNull($response->structuredData);
        $this->assertEquals('School info', $response->structuredData['answer']);
    }

    public function test_usage_log_created_on_success(): void
    {
        Config::set('ai.features.school_chatbot', true);
        Config::set('ai.logging_enabled', true);
        $this->fake->queueResponse(new AiResponse(
            success: true,
            textOutput: '{"answer": "ok", "suggested_actions": []}',
            provider: 'fake',
            model: 'test-model',
            usage: new AiUsage(10, 5, 15),
            resolvedModel: 'test-model',
        ));

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Test',
            schema: [
                'fields' => ['answer' => 'string', 'suggested_actions' => 'array'],
                'required' => ['answer', 'suggested_actions'],
            ],
        );

        $this->manager->generate($request);

        $this->assertDatabaseHas('ai_usage_logs', [
            'feature' => 'school_chatbot',
            'status' => 'success',
        ]);
    }

    public function test_invalid_structured_output_is_logged_as_error(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $this->fake->queueInvalidJson('test-model');

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Test',
            schema: [
                'fields' => ['answer' => 'string'],
                'required' => ['answer'],
            ],
        );

        $response = $this->manager->generate($request);

        $this->assertFalse($response->success);
        $this->assertDatabaseHas('ai_usage_logs', [
            'feature' => 'school_chatbot',
            'status' => 'error',
            'error_category' => 'structured_validation_failed',
        ]);
    }

    public function test_fallback_flag_true_on_failure(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $this->fake->queueTimeout();

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Test',
        );

        $response = $this->manager->generate($request);

        $this->assertTrue($response->fallbackUsed);
    }

    public function test_fallback_flag_false_on_success(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $this->fake->queueSuccess('OK');

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Test',
        );

        $response = $this->manager->generate($request);

        $this->assertFalse($response->fallbackUsed);
    }

    public function test_fake_provider_records_received_requests(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $this->fake->queueSuccess('OK');

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Halo',
            model: 'test-model',
        );

        $this->manager->generate($request);

        $received = $this->fake->getReceivedRequests();
        $this->assertCount(1, $received);
        $this->assertEquals('Halo', $received[0]['request']->userContent);
        $this->assertEquals('test-model', $received[0]['model']);
    }

    public function test_fake_provider_assert_no_call(): void
    {
        $this->fake->assertNoCall();
        $this->assertEquals(0, $this->fake->getCallCount());
    }

    public function test_fallback_disabled_feature_no_provider_call(): void
    {
        Config::set('ai.features.content_assistant', false);

        $request = new AiRequest(
            feature: 'content_assistant',
            userContent: 'Test',
        );

        $response = $this->manager->generate($request);

        $this->assertFalse($response->success);
        $this->assertEquals(0, $this->fake->getCallCount());
    }

    public function test_resolved_model_in_response(): void
    {
        Config::set('ai.features.school_chatbot', true);
        $this->fake->queueSuccess('OK', 'test-model', new AiUsage(5, 5, 10));

        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Test',
            model: 'test-model',
        );

        $response = $this->manager->generate($request);

        $this->assertEquals('test-model', $response->resolvedModel);
    }
}
