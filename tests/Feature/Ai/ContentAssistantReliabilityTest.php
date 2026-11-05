<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Models\User;
use App\Services\Ai\FakeAiProvider;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * The admin content assistant must finish long rewrites and must not lose a good
 * suggestion over a field it never uses.
 */
class ContentAssistantReliabilityTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiProvider $fake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fake = new FakeAiProvider;
        App::instance(AiProvider::class, $this->fake);
        Config::set('ai.features.content_assistant', true);

        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_full_rewrite_gets_enough_output_tokens_for_a_long_article(): void
    {
        $this->fake->queueStructuredSuccess(['suggested_text' => 'Teks rapi.', 'warnings' => []]);

        $this->assist('improve', str_repeat('Kegiatan sekolah berjalan lancar dan meriah. ', 120));

        $this->assertGreaterThanOrEqual(3000, $this->fake->getLastRequest()['request']->maxTokens);
    }

    public function test_short_tasks_use_small_output_budgets(): void
    {
        $this->fake->queueStructuredSuccess(['suggested_text' => 'Deskripsi singkat.', 'warnings' => []]);

        $this->assist('meta_description', 'Kegiatan lomba mewarnai tingkat kecamatan.');

        $this->assertLessThanOrEqual(400, $this->fake->getLastRequest()['request']->maxTokens);
    }

    public function test_suggestion_survives_an_invented_action(): void
    {
        $this->fake->queueSuccess('{"suggested_text":"Teks rapi.","warnings":[],"suggested_actions":[{"action":"publish","params":{}}]}');

        $this->assist('improve', 'Teks yang perlu dirapikan oleh asisten.')
            ->assertJsonPath('success', true)
            ->assertJsonPath('suggested_text', 'Teks rapi.');
    }

    private function assist(string $action, string $text)
    {
        return $this->postJson(route('admin.ai.content-assistant'), ['action' => $action, 'text' => $text])->assertOk();
    }
}
