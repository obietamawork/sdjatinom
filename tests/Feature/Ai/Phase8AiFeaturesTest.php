<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Ai\FakeAiProvider;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class Phase8AiFeaturesTest extends TestCase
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
        Config::set('ai.features.content_assistant', true);
        Config::set('ai.features.ai_search', true);

        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    public function test_school_chatbot_answers_from_grounded_content_with_source_links(): void
    {
        Page::factory()->published()->create([
            'title' => 'Profil Sekolah',
            'slug' => 'profil-sekolah',
            'content' => 'SD Negeri 1 Jatinom berada di Kabupaten Wonogiri dan memiliki lingkungan belajar yang ramah.',
        ]);

        $this->fake->queueStructuredSuccess([
            'answer' => 'SD Negeri 1 Jatinom berada di Kabupaten Wonogiri.',
            'suggested_actions' => [],
            'sources' => [],
            'confidence' => 'high',
        ]);

        $response = $this->postJson(route('chatbot.school'), [
            'question' => 'SD Negeri 1 Jatinom berada di mana?',
        ]);

        $response->assertOk()
            ->assertJsonPath('answer', 'SD Negeri 1 Jatinom berada di Kabupaten Wonogiri.')
            ->assertJsonPath('sources.0.title', 'Profil Sekolah');

        $this->assertSame(1, $this->fake->getCallCount());
    }

    public function test_school_chatbot_missing_grounded_content_uses_non_ai_fallback(): void
    {
        $response = $this->postJson(route('chatbot.school'), [
            'question' => 'Apa warna seragam hari galaksi?',
        ]);

        $response->assertOk()
            ->assertJsonPath('fallback_used', true)
            ->assertJsonPath('sources', []);

        $this->assertSame(0, $this->fake->getCallCount());
    }

    public function test_school_chatbot_answers_general_school_identity_questions_from_site_settings(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Negeri 1 Jatinom',
            'school_short_name' => 'SDN 1 Jatinom',
            'tagline' => 'Sekolah dasar ramah dan berprestasi.',
        ]);

        $this->fake->queueStructuredSuccess([
            'answer' => 'Ini adalah website resmi SD Negeri 1 Jatinom. Saya asisten informasi sekolah.',
            'suggested_actions' => [],
            'sources' => [],
            'confidence' => 'high',
        ]);

        $response = $this->postJson(route('chatbot.school'), [
            'question' => 'halo, ini dengan siapa',
        ]);

        $response->assertOk()
            ->assertJsonPath('answer', 'Ini adalah website resmi SD Negeri 1 Jatinom. Saya asisten informasi sekolah.')
            ->assertJsonPath('sources.0.title', 'SD Negeri 1 Jatinom');

        $this->assertSame(1, $this->fake->getCallCount());
    }

    public function test_ai_search_keeps_database_results_when_ai_fails(): void
    {
        Page::factory()->published()->create([
            'title' => 'Visi dan Misi',
            'slug' => 'visi-misi',
            'content' => 'Visi sekolah adalah membentuk peserta didik berkarakter dan berprestasi.',
        ]);

        $this->fake->queueProviderError();

        $response = $this->get(route('search.index', ['q' => 'visi sekolah']));

        $response->assertOk()
            ->assertSee('Visi dan Misi')
            ->assertSee('pencarian database');
    }

    public function test_ai_search_uses_official_school_context_for_identity_query(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Negeri 1 Jatinom',
            'school_short_name' => 'SDN 1 Jatinom',
            'tagline' => 'Sekolah dasar ramah dan berprestasi.',
        ]);

        $this->fake->queueStructuredSuccess([
            'normalized_query' => 'informasi sekolah',
            'summary' => 'SD Negeri 1 Jatinom adalah sekolah dasar negeri.',
            'suggested_actions' => [],
        ]);

        $response = $this->get(route('search.index', ['q' => 'sekolah jatinom']));

        $response->assertOk()
            ->assertSee('Ringkasan AI')
            ->assertSee('SD Negeri 1 Jatinom');

        $this->assertSame(1, $this->fake->getCallCount());
    }

    public function test_admin_content_assistant_requires_authentication(): void
    {
        $response = $this->postJson(route('admin.ai.content-assistant'), [
            'action' => 'simplify',
            'text' => 'Konten halaman sekolah yang cukup panjang untuk diuji.',
        ]);

        $response->assertRedirect(route('admin.login'));
        $this->assertSame(0, $this->fake->getCallCount());
    }

    public function test_admin_content_assistant_returns_original_and_suggestion_for_authenticated_admin(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->fake->queueStructuredSuccess([
            'suggested_text' => 'Konten sekolah yang lebih rapi.',
            'warnings' => ['Periksa kembali tanggal kegiatan.'],
            'suggested_actions' => [],
        ]);

        $response = $this->postJson(route('admin.ai.content-assistant'), [
            'action' => 'improve_grammar',
            'text' => 'Konten sekolah yang perlu dirapikan tata bahasanya.',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('suggested_text', 'Konten sekolah yang lebih rapi.')
            ->assertJsonPath('warnings.0', 'Periksa kembali tanggal kegiatan.');
    }

    public function test_admin_content_assistant_reports_empty_ai_output_as_failure(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->fake->queueStructuredSuccess([
            'suggested_text' => '',
            'warnings' => [],
            'suggested_actions' => [],
        ]);

        $response = $this->postJson(route('admin.ai.content-assistant'), [
            'action' => 'improve_grammar',
            'text' => 'Konten sekolah yang perlu dirapikan tata bahasanya.',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', false)
            ->assertJsonPath('suggested_text', '')
            ->assertJsonPath('warnings.0', 'Output AI kosong atau tidak sesuai format.');
    }
}
