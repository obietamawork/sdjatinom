<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\AiProvider;
use App\Enums\ComplaintChatAction;
use App\Enums\ComplaintChatState;
use App\Enums\PpdbChatAction;
use App\Enums\PpdbChatState;
use App\Enums\PublicChatbotTool;
use App\Models\PpdbPeriod;
use App\Services\Ai\FakeAiProvider;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Phase9ChatbotFoundationsTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiProvider $fake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fake = new FakeAiProvider;
        App::instance(AiProvider::class, $this->fake);

        Config::set('ai.enabled', true);
        Config::set('ai.logging_enabled', false);
        Config::set('ai.features.ppdb_chatbot_foundation', true);
        Config::set('ai.features.complaint_chatbot_foundation', true);
        Config::set('ai.features.school_chatbot', true);

        $this->withoutMiddleware([
            PreventRequestForgery::class,
            ThrottleRequests::class,
        ]);
    }

    public function test_feature_flags_control_widget_visibility(): void
    {
        $this->get(route('ppdb.index'))
            ->assertOk()
            ->assertSee('data-chatbot-tool="'.PublicChatbotTool::PpdbRegistration->value.'"', false)
            ->assertDontSee('data-foundation-chatbot', false);
        $this->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('data-chatbot-tool="'.PublicChatbotTool::ComplaintSubmission->value.'"', false)
            ->assertDontSee('data-foundation-chatbot', false);

        Config::set('ai.features.ppdb_chatbot_foundation', false);
        Config::set('ai.features.complaint_chatbot_foundation', false);

        $this->get(route('ppdb.index'))
            ->assertDontSee('data-chatbot-tool="'.PublicChatbotTool::PpdbRegistration->value.'"', false);
        $this->get(route('complaints.index'))
            ->assertDontSee('data-chatbot-tool="'.PublicChatbotTool::ComplaintSubmission->value.'"', false);
    }

    public function test_disabled_feature_returns_structured_non_ai_fallback(): void
    {
        Config::set('ai.features.ppdb_chatbot_foundation', false);

        $this->postJson(route('chatbot.ppdb'), ['message' => 'Apa syarat pendaftaran?'])
            ->assertOk()
            ->assertJsonPath('state', PpdbChatState::Welcome->value)
            ->assertJsonPath('fallback_used', true)
            ->assertJsonPath('fallback_reason', 'feature_disabled')
            ->assertJsonStructure(['answer', 'state', 'suggested_actions', 'redirect_url']);

        $this->fake->assertNoCall();
    }

    public function test_ppdb_faq_uses_authoritative_period_without_ai(): void
    {
        PpdbPeriod::factory()->create([
            'name' => 'PPDB Gelombang Resmi',
            'requirements' => "Kartu Keluarga\nAkta Kelahiran",
        ]);

        $this->postJson(route('chatbot.ppdb'), ['message' => 'Apa persyaratan PPDB?'])
            ->assertOk()
            ->assertJsonPath('state', PpdbChatState::Information->value)
            ->assertJsonPath('fallback_used', false)
            ->assertJsonFragment(['answer' => 'Persyaratan PPDB Gelombang Resmi: Kartu Keluarga Akta Kelahiran']);

        $this->fake->assertNoCall();
        $this->assertSame(
            PpdbChatState::Information->value,
            session('chatbot_foundations.ppdb.state'),
        );
    }

    public function test_ppdb_open_form_requires_explicit_action_and_does_not_create_applicant(): void
    {
        $this->postJson(route('chatbot.ppdb'), ['action' => PpdbChatAction::OpenForm->value])
            ->assertOk()
            ->assertJsonPath('state', PpdbChatState::RedirectToForm->value)
            ->assertJsonPath('redirect_url', route('ppdb.create'))
            ->assertJsonPath('redirect_label', 'Buka Formulir PPDB');

        $this->assertDatabaseCount('ppdb_applicants', 0);
        $this->assertDatabaseCount('ppdb_consents', 0);
    }

    public function test_ppdb_rejects_unknown_and_out_of_state_actions(): void
    {
        $this->postJson(route('chatbot.ppdb'), ['action' => 'approve_applicant'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('action');

        $this->postJson(route('chatbot.ppdb'), ['action' => PpdbChatAction::Finish->value])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('action');
    }

    public function test_ppdb_ai_response_is_structured_and_personal_patterns_are_redacted(): void
    {
        $this->fake->queueStructuredSuccess([
            'answer' => 'Gunakan informasi resmi pada halaman PPDB.',
            'suggested_actions' => [
                ['action' => PpdbChatAction::ViewSchedule->value, 'params' => []],
            ],
        ]);

        $this->postJson(route('chatbot.ppdb'), [
            'message' => 'Bantu pertanyaan lain untuk wali@example.test',
        ])->assertOk()
            ->assertJsonPath('answer', 'Gunakan informasi resmi pada halaman PPDB.')
            ->assertJsonPath('suggested_actions.0.action', PpdbChatAction::ViewSchedule->value);

        $request = $this->fake->getLastRequest()['request'];
        $this->assertStringContainsString('[EMAIL REDACTED]', $request->userContent);
        $this->assertStringNotContainsString('wali@example.test', $request->userContent);
        $this->assertSame('ppdb_chatbot_foundation', $request->feature);
    }

    public function test_ppdb_provider_failure_uses_deterministic_fallback(): void
    {
        $this->fake->queueTimeout();

        $this->postJson(route('chatbot.ppdb'), ['message' => 'Pertanyaan khusus yang belum dikenali'])
            ->assertOk()
            ->assertJsonPath('fallback_used', true)
            ->assertJsonCount(4, 'suggested_actions');
    }

    public function test_cross_feature_ai_action_is_rejected_and_replaced_with_fallback(): void
    {
        $this->fake->queueStructuredSuccess([
            'answer' => 'Jawaban yang tidak boleh dipakai.',
            'suggested_actions' => [
                ['action' => ComplaintChatAction::OpenForm->value, 'params' => []],
            ],
        ]);

        $this->postJson(route('chatbot.ppdb'), ['message' => 'Pertanyaan khusus lintas fitur'])
            ->assertOk()
            ->assertJsonPath('fallback_used', true)
            ->assertJsonPath('fallback_reason', 'invalid_feature_action');
    }

    public function test_empty_ai_answer_uses_controlled_fallback(): void
    {
        $this->fake->queueStructuredSuccess([
            'answer' => '   ',
            'suggested_actions' => [],
        ]);

        $this->postJson(route('chatbot.ppdb'), ['message' => 'Pertanyaan khusus tanpa jawaban'])
            ->assertOk()
            ->assertJsonPath('fallback_used', true)
            ->assertJsonPath('fallback_reason', 'empty_response');
    }

    public function test_complaint_choices_explain_privacy_without_creating_ticket(): void
    {
        $this->postJson(route('chatbot.complaint'), [
            'action' => ComplaintChatAction::ChooseAnonymous->value,
        ])->assertOk()
            ->assertJsonPath('state', ComplaintChatState::ChooseAnonymous->value)
            ->assertJsonFragment(['action' => ComplaintChatAction::OpenForm->value]);

        $this->assertDatabaseCount('complaint_tickets', 0);
        $this->assertDatabaseCount('complaint_status_histories', 0);
    }

    public function test_complaint_open_form_does_not_submit_report(): void
    {
        $this->postJson(route('chatbot.complaint'), [
            'action' => ComplaintChatAction::OpenForm->value,
        ])->assertOk()
            ->assertJsonPath('state', ComplaintChatState::RedirectToForm->value)
            ->assertJsonPath('redirect_url', route('complaints.create'));

        $this->assertDatabaseCount('complaint_tickets', 0);
    }

    public function test_complaint_ai_response_uses_only_feature_actions(): void
    {
        $this->fake->queueStructuredSuccess([
            'answer' => 'Anda dapat memilih anonim atau mencantumkan identitas.',
            'suggested_actions' => [
                ['action' => ComplaintChatAction::ChooseAnonymous->value, 'params' => []],
                ['action' => ComplaintChatAction::IncludeContact->value, 'params' => []],
            ],
        ]);

        $this->postJson(route('chatbot.complaint'), ['message' => 'Apa pilihan yang tersedia bagi pelapor?'])
            ->assertOk()
            ->assertJsonPath('state', ComplaintChatState::ExplainProcess->value)
            ->assertJsonCount(2, 'suggested_actions');

        $this->assertSame('complaint_chatbot_foundation', $this->fake->getLastRequest()['request']->feature);
    }

    public function test_dangerous_complaint_ai_action_falls_back_without_database_changes(): void
    {
        $this->fake->queueStructuredSuccess([
            'answer' => 'Saya akan mengubah status.',
            'suggested_actions' => [
                ['action' => 'change_status', 'params' => []],
            ],
        ]);

        $this->postJson(route('chatbot.complaint'), ['message' => 'Tolong lakukan tindakan khusus'])
            ->assertOk()
            ->assertJsonPath('fallback_used', true);

        $this->assertDatabaseCount('complaint_tickets', 0);
        $this->assertDatabaseCount('complaint_status_histories', 0);
        $this->assertDatabaseCount('complaint_follow_ups', 0);
    }

    public function test_complaint_endpoint_rejects_unknown_action_and_oversized_message(): void
    {
        $this->postJson(route('chatbot.complaint'), ['action' => 'send_report'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('action');

        $this->postJson(route('chatbot.complaint'), ['message' => str_repeat('a', 501)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');
    }

    public function test_restart_clears_conversation_turns(): void
    {
        $this->postJson(route('chatbot.ppdb'), ['action' => PpdbChatAction::OpenForm->value]);
        $this->postJson(route('chatbot.ppdb'), ['action' => PpdbChatAction::Finish->value]);

        $this->assertCount(2, session('chatbot_foundations.ppdb.turns'));

        $this->postJson(route('chatbot.ppdb'), ['action' => PpdbChatAction::Restart->value])
            ->assertOk()
            ->assertJsonPath('state', PpdbChatState::Welcome->value);

        $this->assertSame([], session('chatbot_foundations.ppdb.turns'));
    }

    public function test_ppdb_and_complaint_sessions_are_isolated(): void
    {
        $this->postJson(route('chatbot.ppdb'), ['action' => PpdbChatAction::ViewSchedule->value]);
        $this->postJson(route('chatbot.complaint'), ['action' => ComplaintChatAction::ChooseAnonymous->value]);

        $this->assertSame(PpdbChatState::Information->value, session('chatbot_foundations.ppdb.state'));
        $this->assertSame(ComplaintChatState::ChooseAnonymous->value, session('chatbot_foundations.complaint.state'));
    }

    public function test_foundation_routes_have_public_rate_limits(): void
    {
        $this->assertContains('throttle:20,1', Route::getRoutes()->getByName('chatbot.ppdb')->gatherMiddleware());
        $this->assertContains('throttle:20,1', Route::getRoutes()->getByName('chatbot.complaint')->gatherMiddleware());
    }
}
