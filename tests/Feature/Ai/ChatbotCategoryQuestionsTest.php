<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Data\Ai\AiResponse;
use App\Enums\AiErrorCategory;
use App\Models\Facility;
use App\Models\StaffMember;
use App\Services\Ai\FakeAiProvider;
use App\Services\Ai\Features\GroundedContentRetrievalService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * Visitors ask about a whole category ("fasilitas apa saja?"). The records of that
 * category rarely contain the question words, so they must still reach the AI
 * context and the non-AI fallback.
 */
class ChatbotCategoryQuestionsTest extends TestCase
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

    public function test_category_question_retrieves_that_categorys_public_records(): void
    {
        $this->createFacilities();

        $titles = collect(app(GroundedContentRetrievalService::class)->search('Fasilitas apa saja yang ada di sekolah?', 10))
            ->pluck('title');

        $this->assertContains('Perpustakaan', $titles);
        $this->assertContains('Lapangan Olahraga', $titles);
        $this->assertNotContains('Gudang Arsip', $titles);
    }

    public function test_ai_receives_category_records_as_context(): void
    {
        $this->createFacilities();
        $this->fake->queueStructuredSuccess([
            'answer' => 'Sekolah memiliki Perpustakaan dan Lapangan Olahraga.',
            'suggested_actions' => [],
        ]);

        $this->postJson(route('chatbot.school'), ['question' => 'Fasilitas apa saja yang ada di sekolah?'])
            ->assertOk()
            ->assertJsonPath('answer', 'Sekolah memiliki Perpustakaan dan Lapangan Olahraga.')
            ->assertJsonPath('fallback_used', false);

        $context = collect($this->fake->getLastRequest()['request']->context)->pluck('content')->implode("\n");
        $this->assertStringContainsString('Perpustakaan', $context);
        $this->assertStringContainsString('Lapangan Olahraga', $context);
    }

    public function test_without_ai_the_chatbot_still_lists_records_from_the_database(): void
    {
        $this->createFacilities();
        $this->fake->queueResponse(new AiResponse(success: false, errorCategory: AiErrorCategory::Configuration->value));

        $answer = $this->postJson(route('chatbot.school'), ['question' => 'Fasilitas apa saja yang ada di sekolah?'])
            ->assertOk()
            ->assertJsonPath('fallback_used', true)
            ->json('answer');

        $this->assertStringContainsString('Perpustakaan', $answer);
        $this->assertStringContainsString('Lapangan Olahraga', $answer);
        $this->assertStringNotContainsString('Gudang Arsip', $answer);
    }

    public function test_without_ai_an_empty_category_says_so_and_points_to_the_page(): void
    {
        $this->fake->queueResponse(new AiResponse(success: false, errorCategory: AiErrorCategory::Configuration->value));

        $this->postJson(route('chatbot.school'), ['question' => 'Siapa saja guru di sekolah ini?'])
            ->assertOk()
            ->assertJsonPath('fallback_used', true)
            ->assertJsonPath('sources.0.url', route('staff-members.index'));
    }

    public function test_without_ai_staff_question_lists_public_staff(): void
    {
        StaffMember::factory()->create(['name' => 'Ibu Sri Wahyuni', 'position' => 'Guru Kelas 1', 'is_active' => true, 'is_public' => true]);
        StaffMember::factory()->create(['name' => 'Pak Rahasia', 'is_active' => true, 'is_public' => false]);
        $this->fake->queueResponse(new AiResponse(success: false, errorCategory: AiErrorCategory::Configuration->value));

        $answer = $this->postJson(route('chatbot.school'), ['question' => 'Siapa saja guru di sekolah ini?'])
            ->assertOk()
            ->json('answer');

        $this->assertStringContainsString('Ibu Sri Wahyuni', $answer);
        $this->assertStringNotContainsString('Pak Rahasia', $answer);
    }

    public function test_ai_search_lists_category_records_for_a_category_query(): void
    {
        $this->createFacilities();
        $this->fake->queueResponse(new AiResponse(success: false, errorCategory: AiErrorCategory::Configuration->value));

        $this->get(route('search.index', ['q' => 'fasilitas sekolah']))
            ->assertOk()
            ->assertSee('Perpustakaan')
            ->assertSee('Lapangan Olahraga')
            ->assertDontSee('Kode fallback')
            ->assertDontSee('Kesalahan Konfigurasi');
    }

    private function createFacilities(): void
    {
        Facility::factory()->publiclyVisible()->create([
            'name' => 'Perpustakaan',
            'summary' => 'Ruang baca dengan koleksi buku cerita anak.',
            'description' => 'Dibuka setiap hari belajar.',
            'location' => 'Gedung utama',
        ]);
        Facility::factory()->publiclyVisible()->create([
            'name' => 'Lapangan Olahraga',
            'summary' => 'Tempat upacara dan olahraga.',
            'description' => 'Lapangan terbuka.',
            'location' => 'Halaman depan',
        ]);
        Facility::factory()->private()->create([
            'name' => 'Gudang Arsip',
            'summary' => 'Tidak untuk publik.',
        ]);
    }
}
