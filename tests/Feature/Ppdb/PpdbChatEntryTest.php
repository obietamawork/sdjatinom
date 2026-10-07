<?php

namespace Tests\Feature\Ppdb;

use App\Enums\PpdbApplicantStatus;
use App\Enums\PpdbChatEntryAction;
use App\Enums\PpdbChatEntryState;
use App\Enums\PpdbDocumentType;
use App\Models\PpdbApplicant;
use App\Models\PpdbPeriod;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbChatEntryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([PreventRequestForgery::class, ThrottleRequests::class]);
        Storage::fake('local');
        Mail::fake();
        PpdbPeriod::factory()->create();
    }

    public function test_ppdb_entry_is_exposed_through_the_single_global_chatbot(): void
    {
        $this->get(route('ppdb.index'))
            ->assertOk()
            ->assertSee('data-chatbot-tool="ppdb_registration"', false)
            ->assertDontSee('Isi Data PPDB dengan Panduan Chat');

        PpdbPeriod::query()->update(['is_active' => false]);
        $this->get(route('ppdb.index'))
            ->assertOk()
            ->assertSee('data-chatbot-tool="ppdb_registration"', false);
    }

    public function test_start_and_each_field_are_backend_validated(): void
    {
        $this->postJson(route('chatbot.ppdb.entry'), ['action' => PpdbChatEntryAction::Start->value])
            ->assertOk()
            ->assertJsonPath('state', PpdbChatEntryState::Collecting->value)
            ->assertJsonFragment(['action' => PpdbChatEntryAction::Cancel->value]);

        $this->postJson(route('chatbot.ppdb.entry'), ['message' => str_repeat('A', 151)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('full_name');
    }

    public function test_optional_fields_can_be_skipped_but_required_fields_cannot(): void
    {
        $this->start();

        $this->postJson(route('chatbot.ppdb.entry'), ['message' => 'Nama Calon Siswa'])
            ->assertOk();
        $this->postJson(route('chatbot.ppdb.entry'), ['action' => PpdbChatEntryAction::Skip->value])
            ->assertOk();

        $this->postJson(route('chatbot.ppdb.entry'), ['action' => PpdbChatEntryAction::Skip->value])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('action');
    }

    public function test_complete_chat_registration_requires_data_confirmation_documents_and_final_consent(): void
    {
        $this->start();
        $this->postJson(route('chatbot.ppdb.entry'), ['message' => 'Nama Calon Siswa'])->assertOk();
        $this->postJson(route('chatbot.ppdb.entry'), ['action' => PpdbChatEntryAction::Skip->value])->assertOk();

        foreach (['1234567890123456', 'Laki-laki', 'Jatinom', '2019-01-01', 'Alamat resmi'] as $message) {
            $response = $this->postJson(route('chatbot.ppdb.entry'), ['message' => $message]);
            $response->assertOk();
        }

        $this->postJson(route('chatbot.ppdb.entry'), ['action' => PpdbChatEntryAction::Skip->value])->assertOk();
        $this->postJson(route('chatbot.ppdb.entry'), ['message' => 'Nama Wali'])->assertOk();
        $this->postJson(route('chatbot.ppdb.entry'), ['message' => 'Ayah'])->assertOk();
        $this->postJson(route('chatbot.ppdb.entry'), ['message' => '081234567890'])->assertOk();
        $this->postJson(route('chatbot.ppdb.entry'), ['action' => PpdbChatEntryAction::Skip->value])->assertOk();

        $this->assertDatabaseCount('ppdb_applicants', 0);
        $this->postJson(route('chatbot.ppdb.entry'), ['action' => PpdbChatEntryAction::Confirm->value])
            ->assertOk()
            ->assertJsonPath('state', PpdbChatEntryState::Documents->value)
            ->assertJsonPath('input_type', 'file')
            ->assertJsonPath('input_name', PpdbDocumentType::FamilyCard->value);

        $this->assertDatabaseHas('ppdb_applicants', ['status' => PpdbApplicantStatus::Draft->value]);
        $this->assertDatabaseCount('ppdb_documents', 0);

        $this->post(route('chatbot.ppdb.entry'), [
            'document_type' => PpdbDocumentType::BirthCertificate->value,
            'document' => UploadedFile::fake()->create('akta-terlalu-awal.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('document_type');
        $this->assertDatabaseCount('ppdb_documents', 0);

        $this->post(route('chatbot.ppdb.entry'), [
            'document_type' => PpdbDocumentType::FamilyCard->value,
            'document' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('state', PpdbChatEntryState::Documents->value)
            ->assertJsonPath('input_name', PpdbDocumentType::BirthCertificate->value);

        $this->post(route('chatbot.ppdb.entry'), [
            'document_type' => PpdbDocumentType::BirthCertificate->value,
            'document' => UploadedFile::fake()->create('akta.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('state', PpdbChatEntryState::Consent->value)
            ->assertJsonFragment(['action' => PpdbChatEntryAction::Submit->value]);

        $this->assertDatabaseCount('ppdb_documents', 2);
        $this->assertDatabaseCount('ppdb_consents', 0);

        $this->postJson(route('chatbot.ppdb.entry'), ['action' => PpdbChatEntryAction::Submit->value])
            ->assertOk()
            ->assertJsonPath('state', PpdbChatEntryState::Submitted->value)
            ->assertJsonPath('redirect_url', route('ppdb.success'));

        $applicant = PpdbApplicant::query()->with('documents')->firstOrFail();
        $this->assertSame(PpdbApplicantStatus::Submitted, $applicant->status);
        $this->assertNotNull($applicant->registration_number);
        $this->assertNotNull($applicant->tracking_token_hash);
        $this->assertDatabaseCount('ppdb_consents', 1);
        $this->assertDatabaseCount('ppdb_status_histories', 1);
        $this->assertNotNull(session('ppdb.submitted_tracking_token'));

        foreach ($applicant->documents as $document) {
            Storage::disk('local')->assertExists($document->stored_path);
        }
    }

    public function test_chat_does_not_accept_documents_or_unknown_actions(): void
    {
        $this->postJson(route('chatbot.ppdb.entry'), ['action' => 'upload_document'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('action');

        $this->postJson(route('chatbot.ppdb.entry'), ['message' => 'data:image/png;base64,secret'])
            ->assertUnprocessable();

        $this->assertDatabaseCount('ppdb_applicants', 0);
    }

    public function test_cancel_clears_entry_session_without_creating_data(): void
    {
        $this->start();
        $this->postJson(route('chatbot.ppdb.entry'), ['action' => PpdbChatEntryAction::Cancel->value])
            ->assertOk()
            ->assertJsonPath('state', PpdbChatEntryState::Cancelled->value);

        $this->assertNull(session('ppdb.chat_entry'));
        $this->assertDatabaseCount('ppdb_applicants', 0);
    }

    private function start(): void
    {
        $this->postJson(route('chatbot.ppdb.entry'), ['action' => PpdbChatEntryAction::Start->value])
            ->assertJsonPath('state', PpdbChatEntryState::Collecting->value);
    }
}
