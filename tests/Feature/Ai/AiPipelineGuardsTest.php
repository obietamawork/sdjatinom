<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiRequest;
use App\Enums\AiErrorCategory;
use App\Services\Ai\AiManager;
use App\Services\Ai\FakeAiProvider;
use App\Services\Ai\OpenRouterProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Guards every AI feature passes through: the global kill switch, per-feature
 * model selection, and the daily request budget.
 */
class AiPipelineGuardsTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiProvider $fake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fake = new FakeAiProvider;
        App::instance(AiProvider::class, $this->fake);

        Config::set('ai.enabled', true);
        Config::set('ai.features.school_chatbot', true);
        Config::set('ai.models.school_chatbot', '');
    }

    public function test_global_kill_switch_stops_every_provider_call(): void
    {
        Config::set('ai.enabled', false);

        $response = $this->manager()->generate($this->request());

        $this->assertFalse($response->success);
        $this->assertSame(AiErrorCategory::Disabled->value, $response->errorCategory);
        $this->assertSame(0, $this->fake->getCallCount());
    }

    public function test_feature_model_from_configuration_is_used(): void
    {
        Config::set('ai.models.school_chatbot', 'vendor/chat-model');

        $this->manager()->generate($this->request());

        $this->assertSame('vendor/chat-model', $this->fake->getLastRequest()['model']);
    }

    public function test_explicit_request_model_wins_over_feature_model(): void
    {
        Config::set('ai.models.school_chatbot', 'vendor/chat-model');

        $this->manager()->generate($this->request(model: 'vendor/explicit'));

        $this->assertSame('vendor/explicit', $this->fake->getLastRequest()['model']);
    }

    public function test_daily_request_limit_caps_provider_calls_across_sessions(): void
    {
        Config::set('ai.daily_request_limit', 2);

        $this->manager()->generate($this->request(session: 'a'));
        $this->manager()->generate($this->request(session: 'b'));
        $third = $this->manager()->generate($this->request(session: 'c'));

        $this->assertSame(2, $this->fake->getCallCount());
        $this->assertFalse($third->success);
        $this->assertTrue($third->fallbackUsed);
    }

    public function test_model_reasoning_is_off_by_default_for_fast_answers(): void
    {
        $this->sendThroughOpenRouter();

        Http::assertSent(fn ($request) => ($request['reasoning'] ?? null) === ['enabled' => false]);
    }

    public function test_model_reasoning_can_be_turned_back_on(): void
    {
        Config::set('ai.reasoning_enabled', true);

        $this->sendThroughOpenRouter();

        Http::assertSent(fn ($request) => ! array_key_exists('reasoning', $request->data()));
    }

    private function sendThroughOpenRouter(): void
    {
        Config::set('services.openrouter.api_key', 'sk-test-key');
        Http::fake(['openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => '{"answer":"OK"}'], 'finish_reason' => 'stop']],
        ])]);

        (new OpenRouterProvider)->generate($this->request());
    }

    private function manager(): AiManager
    {
        return App::make(AiManager::class);
    }

    private function request(?string $model = null, string $session = 'session'): AiRequest
    {
        return new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Halo',
            model: $model,
            metadata: ['session_hash' => $session],
        );
    }
}
