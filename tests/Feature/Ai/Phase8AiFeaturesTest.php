<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Enums\ComplaintChatEntryAction;
use App\Enums\PpdbChatEntryAction;
use App\Enums\PublicChatbotTool;
use App\Models\Page;
use App\Models\PpdbPeriod;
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
        Config::set('ai.features.ppdb_chatbot_foundation', true);
        Config::set('ai.features.complaint_chatbot_foundation', true);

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
        $this->fake->queueProviderError();

        $response = $this->postJson(route('chatbot.school'), [
            'question' => 'Apa warna seragam hari galaksi?',
        ]);

        $response->assertOk()
            ->assertJsonPath('fallback_used', true)
            ->assertJsonPath('sources', []);
    }

    public function test_school_chatbot_missing_grounded_content_gives_ai_no_school_facts(): void
    {
        $this->fake->queueStructuredSuccess(['answer' => 'Informasi seragam belum tersedia di website sekolah.']);

        $this->postJson(route('chatbot.school'), ['question' => 'Apa warna seragam hari galaksi?'])
            ->assertOk()
            ->assertJsonPath('answer', 'Informasi seragam belum tersedia di website sekolah.')
            ->assertJsonPath('sources', []);

        $context = $this->fake->getLastRequest()['request']->context;
        $this->assertCount(1, $context);
        $this->assertSame('Layanan website resmi', $context[0]['title']);
    }

    public function test_school_chatbot_displays_transactional_service_menu_without_direct_navigation_links(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Pilih layanan')
            ->assertSee('Informasi Sekolah')
            ->assertSee('Pendaftaran PPDB')
            ->assertSee('Pengaduan')
            ->assertSee('data-chatbot-tool="'.PublicChatbotTool::PpdbRegistration->value.'"', false)
            ->assertSee('data-endpoint="'.route('chatbot.ppdb.entry').'"', false)
            ->assertSee('data-start-action="'.PpdbChatEntryAction::Start->value.'"', false)
            ->assertSee('data-chatbot-tool="'.PublicChatbotTool::ComplaintSubmission->value.'"', false)
            ->assertSee('data-endpoint="'.route('chatbot.complaint.entry').'"', false)
            ->assertSee('data-start-action="'.ComplaintChatEntryAction::Start->value.'"', false);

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

    public function test_school_chatbot_answers_ppdb_information_from_the_active_period_without_starting_registration(): void
    {
        PpdbPeriod::factory()->create([
            'name' => 'PPDB Tahun Ajaran Berjalan',
            'requirements' => "Kartu Keluarga\nAkta Kelahiran",
        ]);
        $this->fake->queueStructuredSuccess([
            'answer' => 'Persyaratan PPDB meliputi Kartu Keluarga dan Akta Kelahiran.',
            'suggested_actions' => [],
            'sources' => [],
            'confidence' => 'high',
        ]);

        $this->postJson(route('chatbot.school'), [
            'question' => 'Apa persyaratan PPDB tahun ini?',
        ])->assertOk()
            ->assertJsonPath('answer', 'Persyaratan PPDB meliputi Kartu Keluarga dan Akta Kelahiran.')
            ->assertJsonPath('sources.0.title', 'PPDB Tahun Ajaran Berjalan')
            ->assertJsonMissingPath('workflow');

        $this->assertSame(1, $this->fake->getCallCount());
    }

    public function test_school_chatbot_guides_common_intents_when_ai_provider_fails(): void
    {
        $cases = [
            [
                'question' => 'dimana saya bisa melihat info guru',
                'answer' => 'Informasi guru dan staf dapat dilihat pada halaman Guru dan Staf resmi SD Negeri 1 Jatinom.',
                'route' => 'staff-members.index',
                'fallback_used' => true,
            ],
            [
                'question' => 'ppdb',
                'answer' => 'Baik, saya akan memulai pengisian PPDB melalui chat. Setiap jawaban akan divalidasi oleh server dan tidak diserahkan kepada AI.',
                'tool' => PublicChatbotTool::PpdbRegistration->value,
                'action' => PpdbChatEntryAction::Start->value,
                'fallback_used' => false,
            ],
            [
                'question' => 'pengaduan',
                'answer' => 'Baik, saya akan memulai pengaduan melalui chat. Tiket hanya dibuat setelah Anda meninjau dan mengonfirmasi laporan.',
                'tool' => PublicChatbotTool::ComplaintSubmission->value,
                'action' => ComplaintChatEntryAction::Start->value,
                'fallback_used' => false,
            ],
            [
                'question' => 'halo',
                'answer' => 'Halo! Selamat datang di layanan informasi resmi SD Negeri 1 Jatinom. Ada yang bisa kami bantu?',
                'route' => 'contact.index',
                'fallback_used' => true,
            ],
        ];

        foreach ($cases as $case) {
            if ($case['fallback_used']) {
                $this->fake->queueProviderError();
            }

            $response = $this->postJson(route('chatbot.school'), ['question' => $case['question']])
                ->assertOk()
                ->assertJsonPath('answer', $case['answer'])
                ->assertJsonPath('fallback_used', $case['fallback_used']);

            if (isset($case['tool'])) {
                $response
                    ->assertJsonPath('sources', [])
                    ->assertJsonPath('workflow.tool', $case['tool'])
                    ->assertJsonPath('workflow.action', $case['action']);
            } else {
                $response->assertJsonPath('sources.0.url', route($case['route']));
            }
        }

        $this->assertSame(2, $this->fake->getCallCount());
    }

    public function test_school_chatbot_routes_natural_service_requests_without_calling_ai(): void
    {
        $cases = [
            [
                'question' => 'Saya ingin melaporkan masalah sekolah',
                'answer' => 'Baik, saya akan memulai pengaduan melalui chat. Tiket hanya dibuat setelah Anda meninjau dan mengonfirmasi laporan.',
                'tool' => PublicChatbotTool::ComplaintSubmission->value,
                'action' => ComplaintChatEntryAction::Start->value,
            ],
            [
                'question' => 'saya ingin melakukan pendaftaran',
                'answer' => 'Baik, saya akan memulai pengisian PPDB melalui chat. Setiap jawaban akan divalidasi oleh server dan tidak diserahkan kepada AI.',
                'tool' => PublicChatbotTool::PpdbRegistration->value,
                'action' => PpdbChatEntryAction::Start->value,
            ],
            [
                'question' => 'mau mengadu tentang masalah di sekolah',
                'answer' => 'Baik, saya akan memulai pengaduan melalui chat. Tiket hanya dibuat setelah Anda meninjau dan mengonfirmasi laporan.',
                'tool' => PublicChatbotTool::ComplaintSubmission->value,
                'action' => ComplaintChatEntryAction::Start->value,
            ],
            [
                'question' => 'cara mendaftarkan anak ke sekolah',
                'answer' => 'Baik, saya akan memulai pengisian PPDB melalui chat. Setiap jawaban akan divalidasi oleh server dan tidak diserahkan kepada AI.',
                'tool' => PublicChatbotTool::PpdbRegistration->value,
                'action' => PpdbChatEntryAction::Start->value,
            ],
        ];

        foreach ($cases as $case) {
            $this->postJson(route('chatbot.school'), ['question' => $case['question']])
                ->assertOk()
                ->assertJsonPath('answer', $case['answer'])
                ->assertJsonPath('sources', [])
                ->assertJsonPath('workflow.tool', $case['tool'])
                ->assertJsonPath('workflow.action', $case['action'])
                ->assertJsonPath('fallback_used', false)
                ->assertJsonPath('fallback_reason', null);
        }

        $this->assertSame(0, $this->fake->getCallCount());
    }

    public function test_main_chatbot_workflow_contract_starts_validated_backend_entry_tools(): void
    {
        PpdbPeriod::factory()->create();

        $ppdbIntent = $this->postJson(route('chatbot.school'), [
            'question' => 'Saya ingin melakukan pendaftaran',
        ])->assertOk();

        $this->postJson(route('chatbot.ppdb.entry'), [
            'action' => $ppdbIntent->json('workflow.action'),
        ])->assertOk()
            ->assertJsonPath('state', 'collecting')
            ->assertJsonPath('answer', 'Ketik nama lengkap calon siswa sesuai dokumen.');

        $complaintIntent = $this->postJson(route('chatbot.school'), [
            'question' => 'Saya ingin melaporkan masalah sekolah',
        ])->assertOk();

        $this->postJson(route('chatbot.complaint.entry'), [
            'action' => $complaintIntent->json('workflow.action'),
        ])->assertOk()
            ->assertJsonPath('state', 'collecting')
            ->assertJsonPath('answer', 'Ketik jenis masukan: Kritik, Saran, atau Pengaduan.');

        $this->assertSame(0, $this->fake->getCallCount());
        $this->assertDatabaseCount('ppdb_applicants', 0);
        $this->assertDatabaseCount('complaint_tickets', 0);
    }

    public function test_school_chatbot_replaces_generic_ai_unavailable_answer_for_navigation_intent(): void
    {
        $this->fake->queueStructuredSuccess([
            'answer' => 'Maaf, informasi guru tersebut belum tersedia pada website sekolah.',
            'suggested_actions' => [],
            'sources' => [],
            'confidence' => 'low',
        ]);

        $this->postJson(route('chatbot.school'), ['question' => 'dimana info guru'])
            ->assertOk()
            ->assertJsonPath('answer', 'Informasi guru dan staf dapat dilihat pada halaman Guru dan Staf resmi SD Negeri 1 Jatinom.')
            ->assertJsonPath('sources.0.url', route('staff-members.index'));

        $this->assertSame(1, $this->fake->getCallCount());
    }

    public function test_school_chatbot_removes_markdown_links_from_ai_answer(): void
    {
        $this->fake->queueStructuredSuccess([
            'answer' => '- [**SD Negeri 1 Jatinom**](http://localhost:8080/kontak)',
            'suggested_actions' => [],
            'sources' => [],
            'confidence' => 'high',
        ]);

        $this->postJson(route('chatbot.school'), ['question' => 'halo'])
            ->assertOk()
            ->assertJsonPath('answer', 'SD Negeri 1 Jatinom')
            ->assertJsonPath('sources.0.url', route('contact.index'));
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
            ->assertSee('hasil langsung dari konten resmi')
            ->assertDontSee('Kode fallback');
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
            'action' => 'improve',
            'text' => 'Konten halaman sekolah yang cukup panjang untuk diuji.',
        ]);

        $response->assertRedirect(route('admin.login'));
        $this->assertSame(0, $this->fake->getCallCount());
    }

    public function test_admin_content_assistant_returns_original_and_suggestion_for_authenticated_admin(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        Config::set('ai.models.content_assistant', 'nvidia/nemotron-3-ultra-550b-a55b:free');

        $this->fake->queueStructuredSuccess([
            'suggested_text' => 'Konten sekolah yang lebih rapi.',
            'warnings' => ['Periksa kembali tanggal kegiatan.'],
            'suggested_actions' => [],
        ]);

        $response = $this->postJson(route('admin.ai.content-assistant'), [
            'action' => 'improve',
            'text' => 'Konten sekolah yang perlu dirapikan tata bahasanya.',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('suggested_text', 'Konten sekolah yang lebih rapi.')
            ->assertJsonPath('warnings.0', 'Periksa kembali tanggal kegiatan.');

        $this->assertSame(
            'nvidia/nemotron-3-ultra-550b-a55b:free',
            $this->fake->getLastRequest()['model'],
        );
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
            'action' => 'improve',
            'text' => 'Konten sekolah yang perlu dirapikan tata bahasanya.',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', false)
            ->assertJsonPath('suggested_text', '')
            ->assertJsonPath('warnings.0', 'Output AI kosong atau tidak sesuai format.');
    }
}
