<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Models\Facility;
use App\Services\Ai\FakeAiProvider;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * Public AI features must not ship visitors' personal data to the provider, and the
 * school chatbot must understand follow-up questions within a session.
 */
class ChatbotPrivacyAndMemoryTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiProvider $fake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fake = new FakeAiProvider;
        App::instance(AiProvider::class, $this->fake);

        Config::set('ai.features.school_chatbot', true);
        Config::set('ai.features.grounded_retrieval', true);
        Config::set('ai.features.source_links', true);
        Config::set('ai.features.ai_search', true);

        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    public function test_chatbot_redacts_personal_data_before_calling_the_ai(): void
    {
        $this->fake->queueStructuredSuccess(['answer' => 'Silakan hubungi sekolah.']);

        $this->postJson(route('chatbot.school'), [
            'question' => 'NIK anak saya 3312345678901234, HP 081234567890, email wali@contoh.id, bisa daftar?',
        ])->assertOk();

        $sent = $this->fake->getLastRequest()['request']->userContent;
        $this->assertStringNotContainsString('3312345678901234', $sent);
        $this->assertStringNotContainsString('081234567890', $sent);
        $this->assertStringNotContainsString('wali@contoh.id', $sent);
    }

    public function test_ai_search_redacts_personal_data_before_calling_the_ai(): void
    {
        Facility::factory()->publiclyVisible()->create(['name' => 'Perpustakaan', 'summary' => 'Ruang baca 081234567890']);
        $this->fake->queueStructuredSuccess(['normalized_query' => 'perpustakaan', 'summary' => 'Ada perpustakaan.', 'suggested_actions' => []]);

        $this->get(route('search.index', ['q' => 'perpustakaan 081234567890']))->assertOk();

        $this->assertStringNotContainsString('081234567890', $this->fake->getLastRequest()['request']->userContent);
    }

    public function test_follow_up_question_keeps_the_conversation_and_its_data(): void
    {
        Facility::factory()->publiclyVisible()->create(['name' => 'kursi', 'summary' => null, 'description' => null, 'location' => 'lantai 1']);

        $this->fake->queueStructuredSuccess(['answer' => 'Fasilitas yang ada adalah kursi.']);
        $this->postJson(route('chatbot.school'), ['question' => 'Fasilitas apa saja yang ada?'])->assertOk();

        $this->fake->queueStructuredSuccess(['answer' => 'Kursi ada di lantai 1.']);
        $this->postJson(route('chatbot.school'), ['question' => 'di mana letaknya?'])
            ->assertOk()
            ->assertJsonPath('answer', 'Kursi ada di lantai 1.');

        $request = $this->fake->getLastRequest()['request'];
        $this->assertSame([
            ['role' => 'user', 'content' => 'Fasilitas apa saja yang ada?'],
            ['role' => 'assistant', 'content' => 'Fasilitas yang ada adalah kursi.'],
        ], $request->history);
        $this->assertStringContainsString('lantai 1', collect($request->context)->pluck('content')->implode("\n"));
    }

    public function test_conversation_memory_is_bounded(): void
    {
        foreach (range(1, 6) as $turn) {
            $this->fake->queueStructuredSuccess(['answer' => "Jawaban {$turn}"]);
            $this->postJson(route('chatbot.school'), ['question' => "Pertanyaan halo nomor {$turn}"])->assertOk();
        }

        $this->assertCount(6, $this->fake->getLastRequest()['request']->history);
    }
}
