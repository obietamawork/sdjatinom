<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiRequest;
use App\Services\Ai\FakeAiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class FakeAiProviderTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiProvider $fake;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fake = new FakeAiProvider;
        App::instance(AiProvider::class, $this->fake);
    }

    public function test_default_response(): void
    {
        $request = new AiRequest(feature: 'test', userContent: 'Hello');
        $response = $this->fake->generate($request);

        $this->assertTrue($response->success);
        $this->assertEquals('Fake AI response', $response->textOutput);
    }

    public function test_queued_success_response(): void
    {
        $this->fake->queueSuccess('Custom response', 'test-model');

        $request = new AiRequest(feature: 'test', userContent: 'Hello');
        $response = $this->fake->generate($request);

        $this->assertTrue($response->success);
        $this->assertEquals('Custom response', $response->textOutput);
        $this->assertEquals('test-model', $response->model);
        $this->assertEquals('fake', $response->provider);
    }

    public function test_queued_structured_success(): void
    {
        $data = ['answer' => 'Test', 'suggested_actions' => []];
        $this->fake->queueStructuredSuccess($data);

        $request = new AiRequest(feature: 'test', userContent: 'Hello');
        $response = $this->fake->generate($request);

        $this->assertTrue($response->success);
        $this->assertNotNull($response->structuredData);
        $this->assertEquals('Test', $response->structuredData['answer']);
    }

    public function test_queued_timeout(): void
    {
        $this->fake->queueTimeout();

        $response = $this->fake->generate(new AiRequest(feature: 'test', userContent: 'Hello'));

        $this->assertFalse($response->success);
        $this->assertEquals('timeout', $response->errorCategory);
    }

    public function test_queued_provider_error(): void
    {
        $this->fake->queueProviderError();

        $response = $this->fake->generate(new AiRequest(feature: 'test', userContent: 'Hello'));

        $this->assertFalse($response->success);
        $this->assertEquals('provider_error', $response->errorCategory);
    }

    public function test_queued_invalid_json(): void
    {
        $this->fake->queueInvalidJson();

        $response = $this->fake->generate(new AiRequest(feature: 'test', userContent: 'Hello'));

        $this->assertTrue($response->success);
        $this->assertStringContainsString('broken', $response->textOutput);
    }

    public function test_queued_responses_in_fifo_order(): void
    {
        $this->fake->queueSuccess('First');
        $this->fake->queueSuccess('Second');

        $r1 = $this->fake->generate(new AiRequest(feature: 'test', userContent: 'A'));
        $r2 = $this->fake->generate(new AiRequest(feature: 'test', userContent: 'B'));

        $this->assertEquals('First', $r1->textOutput);
        $this->assertEquals('Second', $r2->textOutput);
    }

    public function test_records_received_requests(): void
    {
        $request = new AiRequest(
            feature: 'school_chatbot',
            userContent: 'Halo',
            model: 'test-model',
        );

        $this->fake->generate($request);

        $received = $this->fake->getReceivedRequests();
        $this->assertCount(1, $received);
        $this->assertEquals('school_chatbot', $received[0]['request']->feature);
        $this->assertEquals('test-model', $received[0]['model']);
    }

    public function test_assert_no_call_passes(): void
    {
        $this->fake->assertNoCall();
        $this->assertEquals(0, $this->fake->getCallCount());
    }

    public function test_assert_no_call_fails_after_call(): void
    {
        $this->fake->generate(new AiRequest(feature: 'test', userContent: 'Hello'));

        $this->expectException(\RuntimeException::class);
        $this->fake->assertNoCall();
    }

    public function test_get_last_request(): void
    {
        $this->fake->generate(new AiRequest(feature: 'first', userContent: 'A'));
        $this->fake->generate(new AiRequest(feature: 'second', userContent: 'B'));

        $last = $this->fake->getLastRequest();
        $this->assertNotNull($last);
        $this->assertEquals('second', $last['request']->feature);
    }

    public function test_get_call_count(): void
    {
        $this->assertEquals(0, $this->fake->getCallCount());

        $this->fake->generate(new AiRequest(feature: 'test', userContent: 'A'));
        $this->fake->generate(new AiRequest(feature: 'test', userContent: 'B'));

        $this->assertEquals(2, $this->fake->getCallCount());
    }

    public function test_reset_clears_state(): void
    {
        $this->fake->generate(new AiRequest(feature: 'test', userContent: 'A'));
        $this->fake->reset();

        $this->assertEquals(0, $this->fake->getCallCount());
        $this->fake->assertNoCall();
    }
}
