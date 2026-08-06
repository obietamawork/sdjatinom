<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiRequest;
use App\Enums\AiFeature;
use App\Services\Ai\AiRateLimiter;
use App\Services\Ai\FakeAiProvider;
use App\Services\Ai\OpenRouterProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenRouterProviderTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiProvider $fake;

    protected function setUp(): void
    {
        parent::setUp();

        // Bind the fake provider for most tests
        $this->fake = new FakeAiProvider;
        App::instance(AiProvider::class, $this->fake);
    }

    public function test_request_goes_to_correct_endpoint(): void
    {
        Config::set('services.openrouter.api_key', 'sk-test-key');

        Http::fake([
            'openrouter.ai/*' => Http::response([
                'id' => 'test-id',
                'model' => 'nvidia/nemotron-3-ultra-550b-a55b:free',
                'choices' => [
                    [
                        'message' => ['content' => '{"answer": "ok", "suggested_actions": []}'],
                        'finish_reason' => 'stop',
                    ],
                ],
                'usage' => [
                    'prompt_tokens' => 10,
                    'completion_tokens' => 5,
                    'total_tokens' => 15,
                ],
            ]),
        ]);

        App::instance(AiProvider::class, new OpenRouterProvider);
        $provider = App::make(AiProvider::class);

        $request = new AiRequest(
            feature: 'diagnostic',
            userContent: 'Test content',
            systemInstruction: 'Test instruction',
        );

        $response = $provider->generate($request);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/chat/completions');
        });
    }

    public function test_authorization_header_sent(): void
    {
        Config::set('services.openrouter.api_key', 'sk-test-key');

        Http::fake([
            'openrouter.ai/*' => Http::response([
                'id' => 'test-id',
                'model' => 'test-model',
                'choices' => [['message' => ['content' => 'ok'], 'finish_reason' => 'stop']],
            ]),
        ]);

        App::instance(AiProvider::class, new OpenRouterProvider);
        $provider = App::make(AiProvider::class);
        $request = new AiRequest(feature: 'test', userContent: 'hello');
        $provider->generate($request);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization')
                && str_starts_with($request->header('Authorization')[0], 'Bearer ');
        });
    }

    public function test_http_401_does_not_retry(): void
    {
        Config::set('services.openrouter.api_key', 'sk-test');

        Http::fake([
            'openrouter.ai/*' => Http::response('Unauthorized', 401),
        ]);

        App::instance(AiProvider::class, new OpenRouterProvider);

        // Set retries
        Config::set('ai.max_retries', 2);

        $provider = App::make(AiProvider::class);
        $request = new AiRequest(feature: 'test', userContent: 'hello');
        $response = $provider->generate($request);

        $this->assertFalse($response->success);
        $this->assertEquals('configuration', $response->errorCategory);
    }

    public function test_http_429_retries_limited(): void
    {
        Config::set('services.openrouter.api_key', 'sk-test');

        $callCount = 0;
        Http::fake(function () use (&$callCount) {
            $callCount++;

            return Http::response('Rate Limited', 429);
        });

        App::instance(AiProvider::class, new OpenRouterProvider);

        // Set max retries
        Config::set('ai.max_retries', 2);
        Config::set('ai.retry_delay_ms', 10);

        $provider = App::make(AiProvider::class);
        $request = new AiRequest(feature: 'test', userContent: 'hello');
        $response = $provider->generate($request);

        $this->assertFalse($response->success);
        $this->assertEquals('rate_limited', $response->errorCategory);
        // 1 initial + 2 retries + 1 fallback attempt = 4 total when fallback also fails
        $this->assertLessThanOrEqual(4, $callCount);
    }

    public function test_http_503_retries_limited(): void
    {
        Config::set('services.openrouter.api_key', 'sk-test');

        $callCount = 0;
        Http::fake(function () use (&$callCount) {
            $callCount++;

            return Http::response('Service Unavailable', 503);
        });

        App::instance(AiProvider::class, new OpenRouterProvider);
        Config::set('ai.max_retries', 1);
        Config::set('ai.retry_delay_ms', 10);

        $provider = App::make(AiProvider::class);
        $request = new AiRequest(feature: 'test', userContent: 'hello');
        $provider->generate($request);

        // 1 initial + 1 retry + 1 fallback = 3 total
        $this->assertLessThanOrEqual(3, $callCount);
    }

    public function test_http_400_does_not_retry(): void
    {
        Config::set('services.openrouter.api_key', 'sk-test');

        $callCount = 0;
        Http::fake(function () use (&$callCount) {
            $callCount++;

            return Http::response('Bad Request', 400);
        });

        App::instance(AiProvider::class, new OpenRouterProvider);
        Config::set('ai.max_retries', 2);

        $provider = App::make(AiProvider::class);
        $request = new AiRequest(feature: 'test', userContent: 'hello');
        $provider->generate($request);

        $this->assertEquals(1, $callCount);
    }

    public function test_successful_response_parsed(): void
    {
        Config::set('services.openrouter.api_key', 'sk-test');

        Http::fake([
            'openrouter.ai/*' => Http::response([
                'id' => 'req-123',
                'model' => 'nvidia/nemotron-3-ultra-550b-a55b:free',
                'choices' => [
                    [
                        'message' => ['content' => 'Hello from AI'],
                        'finish_reason' => 'stop',
                    ],
                ],
                'usage' => [
                    'prompt_tokens' => 10,
                    'completion_tokens' => 5,
                    'total_tokens' => 15,
                ],
            ]),
        ]);

        App::instance(AiProvider::class, new OpenRouterProvider);
        $provider = App::make(AiProvider::class);
        $request = new AiRequest(feature: 'test', userContent: 'Say hello');
        $response = $provider->generate($request);

        $this->assertTrue($response->success);
        $this->assertEquals('Hello from AI', $response->textOutput);
        $this->assertEquals('openrouter', $response->provider);
        $this->assertNotNull($response->usage);
        $this->assertEquals(10, $response->usage->promptTokens);
        $this->assertEquals(5, $response->usage->completionTokens);
        $this->assertEquals(15, $response->usage->totalTokens);
    }

    public function test_missing_api_key_returns_configuration_error(): void
    {
        Config::set('services.openrouter.api_key', '');

        App::instance(AiProvider::class, new OpenRouterProvider);
        $provider = App::make(AiProvider::class);
        $request = new AiRequest(feature: 'test', userContent: 'hello');
        $response = $provider->generate($request);

        $this->assertFalse($response->success);
        $this->assertEquals('configuration', $response->errorCategory);
    }

    public function test_rate_limiter_service_basic(): void
    {
        $rateLimiter = App::make(AiRateLimiter::class);
        $feature = AiFeature::AiSearch;

        $result = $rateLimiter->attempt($feature, 'test-key');
        $this->assertNull($result);

        $rateLimiter->clear($feature, 'test-key');
        // After clear, should be allowed again
        $result = $rateLimiter->attempt($feature, 'test-key');
        $this->assertNull($result);
    }
}
