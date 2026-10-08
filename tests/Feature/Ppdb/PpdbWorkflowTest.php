<?php

namespace Tests\Feature\Ppdb;

use App\Enums\PpdbApplicantStatus;
use App\Enums\PpdbDocumentType;
use App\Mail\PpdbSubmissionReceived;
use App\Models\PpdbApplicant;
use App\Models\PpdbPeriod;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Storage::fake('local');
        Mail::fake();
    }

    public function test_public_information_page_displays_active_period(): void
    {
        $period = PpdbPeriod::factory()->create(['name' => 'PPDB Utama 2026']);

        $this->get(route('ppdb.index'))
            ->assertOk()
            ->assertSee($period->name)
            ->assertSee('Isi Formulir PPDB');
    }

    public function test_public_tracking_form_is_available(): void
    {
        $this->get(route('ppdb.tracking'))
            ->assertOk()
            ->assertSee('Lacak Status PPDB')
            ->assertSee('Kode pelacakan')
            ->assertDontSee('Nomor pendaftaran');
    }

    public function test_registration_form_is_unavailable_without_open_period(): void
    {
        PpdbPeriod::factory()->closed()->create();

        $this->get(route('ppdb.create'))
            ->assertRedirect(route('ppdb.index'))
            ->assertSessionHas('error');
    }

    public function test_registration_requires_server_side_validation(): void
    {
        PpdbPeriod::factory()->create();

        $this->post(route('ppdb.store'), [])
            ->assertSessionHasErrors([
                'full_name', 'nik', 'gender', 'birth_place', 'birth_date', 'address',
                'guardian_name', 'guardian_relationship', 'guardian_phone',
                'family_card', 'birth_certificate',
            ]);

        $this->assertDatabaseCount('ppdb_applicants', 0);
    }

    public function test_document_validation_rejects_invalid_type_and_oversized_file(): void
    {
        PpdbPeriod::factory()->create();
        $payload = $this->validPayload(includeDocuments: false);
        $payload['family_card'] = UploadedFile::fake()->create('program.exe', 10, 'application/x-msdownload');
        $payload['birth_certificate'] = UploadedFile::fake()->create('akta.pdf', 8193, 'application/pdf');

        $this->post(route('ppdb.store'), $payload)
            ->assertSessionHasErrors(['family_card', 'birth_certificate']);

        $this->assertDatabaseCount('ppdb_applicants', 0);
    }

    public function test_valid_registration_is_saved_as_draft_with_private_documents(): void
    {
        $period = PpdbPeriod::factory()->create();

        $response = $this->post(route('ppdb.store'), $this->validPayload());

        $response->assertRedirect(route('ppdb.review'))
            ->assertSessionHas('ppdb.draft_id');

        $applicant = PpdbApplicant::query()->with('documents')->firstOrFail();
        $this->assertSame($period->id, $applicant->ppdb_period_id);
        $this->assertSame(PpdbApplicantStatus::Draft, $applicant->status);
        $this->assertNull($applicant->registration_number);
        $this->assertCount(2, $applicant->documents);

        foreach ($applicant->documents as $document) {
            Storage::disk('local')->assertExists($document->stored_path);
            $this->assertStringStartsWith('ppdb/documents/'.$applicant->id.'/', $document->stored_path);
            $this->assertFileDoesNotExist(public_path($document->stored_path));
        }
    }

    public function test_draft_can_be_resumed_and_replacing_document_deletes_old_file(): void
    {
        PpdbPeriod::factory()->create();
        $this->post(route('ppdb.store'), $this->validPayload());
        $applicant = PpdbApplicant::query()->with('documents')->firstOrFail();
        $oldFamilyCard = $applicant->documents->firstWhere('type', PpdbDocumentType::FamilyCard)->stored_path;

        $payload = $this->validPayload(includeDocuments: false);
        $payload['full_name'] = 'Nama Calon Diperbarui';
        $payload['family_card'] = UploadedFile::fake()->create('kk-baru.pdf', 120, 'application/pdf');

        $this->withSession(['ppdb.draft_id' => $applicant->id])
            ->post(route('ppdb.store'), $payload)
            ->assertRedirect(route('ppdb.review'));

        Storage::disk('local')->assertMissing($oldFamilyCard);
        $this->assertDatabaseHas('ppdb_applicants', [
            'id' => $applicant->id,
            'full_name' => 'Nama Calon Diperbarui',
        ]);
        $this->assertDatabaseCount('ppdb_documents', 2);
    }

    public function test_review_page_only_uses_the_session_draft(): void
    {
        $draft = PpdbApplicant::factory()->create();

        $this->get(route('ppdb.review'))->assertRedirect(route('ppdb.create'));

        $this->withSession(['ppdb.draft_id' => $draft->id])
            ->get(route('ppdb.review'))
            ->assertOk()
            ->assertSee($draft->full_name)
            ->assertSee('Kirim Pendaftaran');
    }

    public function test_final_submission_requires_explicit_consent(): void
    {
        $applicant = $this->createCompleteDraft();

        $this->withSession(['ppdb.draft_id' => $applicant->id])
            ->post(route('ppdb.submit'), [])
            ->assertSessionHasErrors('consent');

        $this->assertSame(PpdbApplicantStatus::Draft, $applicant->refresh()->status);
        $this->assertDatabaseCount('ppdb_consents', 0);
    }

    public function test_final_submission_creates_number_consent_and_status_history(): void
    {
        $applicant = $this->createCompleteDraft();

        $this->withSession(['ppdb.draft_id' => $applicant->id])
            ->post(route('ppdb.submit'), ['consent' => '1'], [
                'HTTP_USER_AGENT' => 'PPDB Browser Test',
                'REMOTE_ADDR' => '127.0.0.1',
            ])
            ->assertRedirect(route('ppdb.success'))
            ->assertSessionMissing('ppdb.draft_id')
            ->assertSessionHas('ppdb.submitted_id', $applicant->id);

        $applicant->refresh();
        $this->assertSame(PpdbApplicantStatus::Submitted, $applicant->status);
        $this->assertSame(sprintf('PPDB-2026-%05d', $applicant->id), $applicant->registration_number);
        $this->assertNotNull($applicant->tracking_token_hash);
        $this->assertMatchesRegularExpression('/^PPDB(-[A-HJKMNP-Z2-9]{4}){4}$/', (string) session('ppdb.submitted_tracking_token'));
        $this->assertNotNull($applicant->submitted_at);
        $this->assertDatabaseHas('ppdb_consents', [
            'ppdb_applicant_id' => $applicant->id,
            'consent_version' => config('ppdb.consent_version'),
        ]);
        $this->assertDatabaseHas('ppdb_status_histories', [
            'ppdb_applicant_id' => $applicant->id,
            'from_status' => PpdbApplicantStatus::Draft->value,
            'to_status' => PpdbApplicantStatus::Submitted->value,
        ]);
        Mail::assertSent(PpdbSubmissionReceived::class, function (PpdbSubmissionReceived $mail) use ($applicant) {
            return $mail->hasTo('wali@example.test')
                && $mail->registrationNumber === $applicant->registration_number
                && preg_match('/^PPDB(-[A-HJKMNP-Z2-9]{4}){4}$/', $mail->trackingToken) === 1;
        });
    }

    public function test_submitted_application_can_be_tracked_from_a_new_session(): void
    {
        $applicant = $this->createCompleteDraft();

        $this->withSession(['ppdb.draft_id' => $applicant->id])
            ->post(route('ppdb.submit'), ['consent' => '1'])
            ->assertRedirect(route('ppdb.success'));

        $trackingToken = session('ppdb.submitted_tracking_token');
        $this->assertIsString($trackingToken);

        $this->withSession([])
            ->post(route('ppdb.track'), [
                'tracking_token' => $trackingToken,
            ])
            ->assertOk()
            ->assertSee($applicant->fresh()->registration_number)
            ->assertSee('Terkirim')
            ->assertDontSee($applicant->full_name)
            ->assertDontSee($applicant->nik);
    }

    public function test_ppdb_tracking_accepts_lowercase_spaces_and_missing_prefix(): void
    {
        $applicant = $this->createCompleteDraft();
        $this->withSession(['ppdb.draft_id' => $applicant->id])
            ->post(route('ppdb.submit'), ['consent' => '1']);

        $code = (string) session('ppdb.submitted_tracking_token');
        $variants = [
            strtolower($code),
            str_replace('-', ' ', $code),
            str_replace('-', '', $code),
            substr($code, 5),
        ];

        foreach ($variants as $variant) {
            $this->withSession([])
                ->post(route('ppdb.track'), ['tracking_token' => $variant])
                ->assertOk()
                ->assertSee($applicant->fresh()->registration_number);
        }
    }

    public function test_ppdb_code_cannot_open_a_complaint_ticket_and_registration_number_alone_fails(): void
    {
        $applicant = $this->createCompleteDraft();
        $this->withSession(['ppdb.draft_id' => $applicant->id])
            ->post(route('ppdb.submit'), ['consent' => '1']);

        $this->withSession([])
            ->post(route('ppdb.track'), ['tracking_token' => $applicant->fresh()->registration_number])
            ->assertRedirect(route('ppdb.tracking'))
            ->assertSessionHasErrors(['tracking_token']);
    }

    public function test_ppdb_tracking_rejects_wrong_token_without_flashing_secret(): void
    {
        $applicant = $this->createCompleteDraft();
        $this->withSession(['ppdb.draft_id' => $applicant->id])
            ->post(route('ppdb.submit'), ['consent' => '1']);

        $response = $this->withSession([])
            ->post(route('ppdb.track'), [
                'tracking_token' => 'PPDB-AAAA-AAAA-AAAA-AAAA',
            ])
            ->assertRedirect(route('ppdb.tracking'))
            ->assertSessionHasErrors(['tracking_token']);

        $this->assertArrayNotHasKey('tracking_token', $response->getSession()->get('_old_input', []));
    }

    public function test_double_submission_does_not_create_duplicate_consent_or_history(): void
    {
        $applicant = $this->createCompleteDraft();
        $session = ['ppdb.draft_id' => $applicant->id];

        $this->withSession($session)->post(route('ppdb.submit'), ['consent' => '1']);
        $this->withSession($session)->post(route('ppdb.submit'), ['consent' => '1'])
            ->assertRedirect(route('ppdb.create'));

        $this->assertDatabaseCount('ppdb_consents', 1);
        $this->assertDatabaseCount('ppdb_status_histories', 1);
    }

    public function test_draft_cannot_be_submitted_after_period_closes(): void
    {
        $applicant = $this->createCompleteDraft();
        $applicant->period->update(['ends_at' => now()->subMinute()]);

        $this->withSession(['ppdb.draft_id' => $applicant->id])
            ->post(route('ppdb.submit'), ['consent' => '1'])
            ->assertSessionHasErrors('consent');

        $this->assertSame(PpdbApplicantStatus::Draft, $applicant->refresh()->status);
    }

    public function test_duplicate_nik_in_same_period_is_rejected(): void
    {
        $period = PpdbPeriod::factory()->create();
        PpdbApplicant::factory()->for($period, 'period')->create(['nik' => '3312345678901234']);

        $this->post(route('ppdb.store'), $this->validPayload())
            ->assertSessionHasErrors('nik');
    }

    private function createCompleteDraft(): PpdbApplicant
    {
        PpdbPeriod::factory()->create();
        $this->post(route('ppdb.store'), $this->validPayload());

        return PpdbApplicant::query()->with(['period', 'documents'])->firstOrFail();
    }

    private function validPayload(bool $includeDocuments = true): array
    {
        $payload = [
            'full_name' => 'Ananda Jatinom',
            'nisn' => '1234567890',
            'nik' => '3312345678901234',
            'gender' => 'L',
            'birth_place' => 'Wonogiri',
            'birth_date' => '2019-05-12',
            'address' => 'Jatinom, Kabupaten Wonogiri',
            'previous_school' => 'TK Jatinom',
            'guardian_name' => 'Budi Jatinom',
            'guardian_relationship' => 'Ayah',
            'guardian_phone' => '081234567890',
            'guardian_email' => 'wali@example.test',
        ];

        if ($includeDocuments) {
            $payload['family_card'] = UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf');
            $payload['birth_certificate'] = UploadedFile::fake()->image('akta.png', 800, 1000);
        }

        return $payload;
    }
}
