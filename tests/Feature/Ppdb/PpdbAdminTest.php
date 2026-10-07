<?php

namespace Tests\Feature\Ppdb;

use App\Enums\PpdbApplicantStatus;
use App\Enums\PpdbDocumentType;
use App\Mail\PpdbStatusUpdated;
use App\Models\PpdbApplicant;
use App\Models\PpdbPeriod;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Storage::fake('local');
        Mail::fake();
    }

    public function test_guest_cannot_access_ppdb_admin_or_private_documents(): void
    {
        $applicant = PpdbApplicant::factory()->create();
        $document = $applicant->documents()->create($this->documentData('private.pdf'));

        $this->get(route('admin.ppdb.applicants.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.ppdb.applicants.documents.download', [$applicant, $document]))
            ->assertRedirect(route('admin.login'));
        $this->get(route('admin.ppdb.applicants.print', $applicant))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_open_applicant_detail_page(): void
    {
        $applicant = PpdbApplicant::factory()->create();
        $applicant->documents()->create($this->documentData('kk.pdf'));

        $this->actingAs($this->admin())
            ->get(route('admin.ppdb.applicants.show', $applicant))
            ->assertOk()
            ->assertSee($applicant->full_name);
    }

    public function test_admin_can_create_period_and_only_one_period_remains_active(): void
    {
        $old = PpdbPeriod::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.ppdb.periods.store'), $this->periodPayload())
            ->assertRedirect(route('admin.ppdb.periods.index'))
            ->assertSessionHas('success');

        $this->assertFalse($old->refresh()->is_active);
        $this->assertDatabaseHas('ppdb_periods', [
            'name' => 'PPDB Tahun Ajaran Baru',
            'school_year' => '2027/2028',
            'is_active' => true,
        ]);
        $this->assertSame(1, PpdbPeriod::query()->active()->count());
    }

    public function test_period_with_applicants_cannot_be_deleted(): void
    {
        $period = PpdbPeriod::factory()->create();
        PpdbApplicant::factory()->for($period, 'period')->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.ppdb.periods.destroy', $period))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('ppdb_periods', ['id' => $period->id]);
    }

    public function test_admin_list_can_filter_by_period_status_and_search(): void
    {
        $period = PpdbPeriod::factory()->create();
        $target = PpdbApplicant::factory()->for($period, 'period')->submitted()->create(['full_name' => 'Calon Target']);
        PpdbApplicant::factory()->create(['full_name' => 'Pendaftar Lain']);

        $this->actingAs($this->admin())
            ->get(route('admin.ppdb.applicants.index', [
                'period_id' => $period->id,
                'status' => PpdbApplicantStatus::Submitted->value,
                'search' => 'Target',
            ]))
            ->assertOk()
            ->assertSee($target->full_name)
            ->assertDontSee('Pendaftar Lain');
    }

    public function test_admin_can_change_status_and_history_records_actor(): void
    {
        $admin = $this->admin();
        $applicant = PpdbApplicant::factory()->submitted()->create([
            'guardian_email' => 'wali@example.test',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.ppdb.applicants.status.update', $applicant), [
                'status' => PpdbApplicantStatus::UnderReview->value,
                'note' => 'Dokumen sedang diperiksa.',
            ])
            ->assertSessionHas('success');

        $this->assertSame(PpdbApplicantStatus::UnderReview, $applicant->refresh()->status);
        $this->assertDatabaseHas('ppdb_status_histories', [
            'ppdb_applicant_id' => $applicant->id,
            'from_status' => PpdbApplicantStatus::Submitted->value,
            'to_status' => PpdbApplicantStatus::UnderReview->value,
            'changed_by' => $admin->id,
            'note' => 'Dokumen sedang diperiksa.',
        ]);
        Mail::assertSent(PpdbStatusUpdated::class, function (PpdbStatusUpdated $mail) use ($applicant) {
            return $mail->hasTo('wali@example.test')
                && $mail->registrationNumber === $applicant->registration_number
                && $mail->statusLabel === PpdbApplicantStatus::UnderReview->label();
        });
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $applicant = PpdbApplicant::factory()->submitted()->create();

        $this->actingAs($this->admin())
            ->patch(route('admin.ppdb.applicants.status.update', $applicant), [
                'status' => PpdbApplicantStatus::Accepted->value,
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(PpdbApplicantStatus::Submitted, $applicant->refresh()->status);
        $this->assertDatabaseCount('ppdb_status_histories', 0);
    }

    public function test_admin_can_download_document_but_cross_applicant_access_returns_404(): void
    {
        $admin = $this->admin();
        $applicant = PpdbApplicant::factory()->create();
        $other = PpdbApplicant::factory()->create();
        $data = $this->documentData('family-card.pdf');
        Storage::disk('local')->put($data['stored_path'], 'private content');
        $document = $applicant->documents()->create($data);

        $this->actingAs($admin)
            ->get(route('admin.ppdb.applicants.documents.download', [$applicant, $document]))
            ->assertOk()
            ->assertHeader('cache-control', 'no-store, private');

        $this->actingAs($admin)
            ->get(route('admin.ppdb.applicants.documents.download', [$other, $document]))
            ->assertNotFound();
    }

    public function test_print_views_require_authentication_and_include_noindex(): void
    {
        $applicant = PpdbApplicant::factory()->submitted()->create();
        $admin = $this->admin();

        $this->get(route('admin.ppdb.recap.print'))->assertRedirect(route('admin.login'));

        $this->actingAs($admin)
            ->get(route('admin.ppdb.applicants.print', $applicant))
            ->assertOk()
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Cetak / Simpan sebagai PDF');
    }

    public function test_recap_print_validates_filters_and_excludes_drafts(): void
    {
        $period = PpdbPeriod::factory()->create();
        $submitted = PpdbApplicant::factory()->for($period, 'period')->submitted()->create(['full_name' => 'Sudah Dikirim']);
        PpdbApplicant::factory()->for($period, 'period')->create(['full_name' => 'Masih Draft']);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.ppdb.recap.print', ['period_id' => $period->id]))
            ->assertOk()
            ->assertSee($submitted->full_name)
            ->assertDontSee('Masih Draft');

        $this->actingAs($admin)
            ->get(route('admin.ppdb.recap.print', ['status' => 'invalid']))
            ->assertSessionHasErrors('status');
    }

    private function admin(): User
    {
        return User::factory()->create(['is_active' => true]);
    }

    private function periodPayload(): array
    {
        return [
            'name' => 'PPDB Tahun Ajaran Baru',
            'school_year' => '2027/2028',
            'description' => 'Penerimaan siswa baru.',
            'requirements' => "Kartu Keluarga\nAkta Kelahiran",
            'starts_at' => now()->subHour()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addMonth()->format('Y-m-d H:i:s'),
            'quota' => 32,
            'is_active' => '1',
        ];
    }

    private function documentData(string $name): array
    {
        return [
            'type' => PpdbDocumentType::FamilyCard,
            'original_name' => $name,
            'stored_path' => 'ppdb/documents/test/'.$name,
            'mime_type' => 'application/pdf',
            'size' => 100,
        ];
    }
}
