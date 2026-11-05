<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiRequest;
use App\Models\Facility;
use App\Services\Ai\FakeAiProvider;
use App\Services\Ai\OpenRouterProvider;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Real models answer correctly but not always in the exact shape the validator
 * expects. A good answer must not be thrown away over an unused field, and a
 * conversational question must reach the AI instead of a canned refusal.
 */
class ChatbotAiOutputTest extends TestCase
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

        $this->withoutMiddleware(PreventRequestForgery::class);

        Facility::factory()->publiclyVisible()->create(['name' => 'kursi', 'summary' => null, 'description' => null, 'location' => 'lantai 1']);
    }

    public function test_answer_is_kept_when_model_writes_confidence_in_indonesian(): void
    {
        $this->fake->queueSuccess('{"answer":"Kursi berada di ruang kelas lantai 1.","suggested_actions":[],"confidence":"tinggi"}');

        $this->ask('dimana kursi itu fasilitas')
            ->assertJsonPath('answer', 'Kursi berada di ruang kelas lantai 1.')
            ->assertJsonPath('fallback_used', false);
    }

    public function test_answer_is_kept_when_model_invents_a_suggested_action(): void
    {
        $this->fake->queueSuccess('{"answer":"Kursi berada di lantai 1.","suggested_actions":[{"action":"buka_halaman","params":{"slug":"fasilitas"}}]}');

        $this->ask('dimana kursi itu fasilitas')
            ->assertJsonPath('answer', 'Kursi berada di lantai 1.')
            ->assertJsonPath('fallback_used', false);
    }

    public function test_answer_is_kept_when_model_wraps_json_in_prose(): void
    {
        $this->fake->queueSuccess("Berikut jawaban saya:\n{\"answer\":\"Kursi ada di lantai 1.\"}\nSemoga membantu.");

        $this->ask('dimana kursi itu fasilitas')
            ->assertJsonPath('answer', 'Kursi ada di lantai 1.')
            ->assertJsonPath('fallback_used', false);
    }

    public function test_conversational_question_reaches_the_ai(): void
    {
        $this->fake->queueSuccess('{"answer":"Ya, saya asisten AI SD Negeri 1 Jatinom. Silakan tanyakan informasi sekolah."}');

        $this->ask('kamu ai? saya ingin tanya')
            ->assertJsonPath('answer', 'Ya, saya asisten AI SD Negeri 1 Jatinom. Silakan tanyakan informasi sekolah.')
            ->assertJsonPath('fallback_used', false)
            ->assertJsonPath('sources', []);

        $this->assertSame(1, $this->fake->getCallCount());

        // Without school data the model is told not to state facts, and gets the service map.
        $request = $this->fake->getLastRequest()['request'];
        $this->assertStringContainsString('Jangan menyebut fakta', $request->systemInstruction);
        $this->assertStringContainsString('PPDB', collect($request->context)->pluck('content')->implode("\n"));
    }

    public function test_conversational_question_uses_safe_reply_when_ai_fails(): void
    {
        $this->fake->queueProviderError();

        $this->ask('kamu ai? saya ingin tanya')
            ->assertJsonPath('fallback_used', true)
            ->assertJsonPath('answer', 'Maaf, informasi tersebut belum tersedia pada website sekolah. Silakan menghubungi pihak SD Negeri 1 Jatinom.');
    }

    public function test_ppdb_status_question_points_to_tracking_not_a_generic_line(): void
    {
        $this->fake->queueStructuredSuccess(['answer' => 'Maaf, status pendaftaran belum tersedia pada website sekolah.']);

        $answer = $this->ask('NIK anak saya 3312345678901234, apakah sudah terdaftar PPDB?')->json('answer');

        $this->assertStringContainsString('Lacak Status PPDB', $answer);
        $this->assertStringContainsString('kode pelacakan', $answer);

        // The AI itself is told the tracking page exists, so it can answer this directly.
        $context = collect($this->fake->getLastRequest()['request']->context)->pluck('content')->implode("\n");
        $this->assertStringContainsString('kode pelacakan', $context);
    }

    public function test_complaint_status_question_points_to_tracking(): void
    {
        $this->fake->queueStructuredSuccess(['answer' => 'Maaf, status laporan belum tersedia pada website sekolah.']);

        $answer = $this->ask('bagaimana cek status pengaduan saya?')->json('answer');

        $this->assertStringContainsString('kode pelacakan', $answer);
    }

    public function test_schema_instruction_tells_the_model_allowed_enum_values(): void
    {
        Config::set('services.openrouter.api_key', 'sk-test-key');
        Http::fake(['openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => '{"status":"draft"}'], 'finish_reason' => 'stop']],
        ])]);

        (new OpenRouterProvider)->generate(new AiRequest(
            feature: 'diagnostic',
            userContent: 'Tes',
            schema: [
                'fields' => ['status' => 'string'],
                'required' => ['status'],
                'enums' => ['status' => ['draft', 'published']],
            ],
        ));

        Http::assertSent(function ($request) {
            $system = collect($request['messages'])->where('role', 'system')->pluck('content')->implode("\n");

            return str_contains($system, 'status') && str_contains($system, 'draft, published');
        });
    }

    private function ask(string $question)
    {
        return $this->postJson(route('chatbot.school'), ['question' => $question])->assertOk();
    }
}
