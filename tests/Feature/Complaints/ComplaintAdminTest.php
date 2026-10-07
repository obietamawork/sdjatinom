<?php

namespace Tests\Feature\Complaints;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintSubmissionType;
use App\Mail\ComplaintStatusUpdated;
use App\Models\ComplaintTicket;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Storage::fake('local');
        Mail::fake();
    }

    public function test_guest_cannot_access_complaint_admin_or_private_attachment(): void
    {
        $ticket = $this->ticketWithAttachment();

        $this->get(route('admin.complaints.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.complaints.show', $ticket))->assertRedirect(route('admin.login'));
        $this->get(route('admin.complaints.attachment.download', $ticket))->assertRedirect(route('admin.login'));
    }

    public function test_admin_list_can_filter_by_status_type_category_and_search(): void
    {
        $target = ComplaintTicket::factory()->create([
            'title' => 'Target Laporan Fasilitas',
            'status' => ComplaintStatus::Verified,
            'submission_type' => ComplaintSubmissionType::Complaint,
            'category' => ComplaintCategory::Facilities,
        ]);
        ComplaintTicket::factory()->create(['title' => 'Masukan Lain']);

        $this->actingAs($this->admin())
            ->get(route('admin.complaints.index', [
                'search' => 'Target',
                'status' => ComplaintStatus::Verified->value,
                'submission_type' => ComplaintSubmissionType::Complaint->value,
                'category' => ComplaintCategory::Facilities->value,
            ]))
            ->assertOk()
            ->assertSee($target->title)
            ->assertDontSee('Masukan Lain');
    }

    public function test_admin_can_change_status_and_history_records_actor(): void
    {
        $admin = $this->admin();
        $ticket = ComplaintTicket::factory()->create([
            'is_anonymous' => false,
            'contact' => 'pelapor@example.test',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.complaints.status.update', $ticket), [
                'status' => ComplaintStatus::Verified->value,
                'note' => 'Laporan dan lampiran sudah diperiksa.',
            ])
            ->assertSessionHas('success');

        $this->assertSame(ComplaintStatus::Verified, $ticket->refresh()->status);
        $this->assertDatabaseHas('complaint_status_histories', [
            'complaint_ticket_id' => $ticket->id,
            'from_status' => ComplaintStatus::Received->value,
            'to_status' => ComplaintStatus::Verified->value,
            'changed_by' => $admin->id,
            'note' => 'Laporan dan lampiran sudah diperiksa.',
        ]);
        Mail::assertSent(ComplaintStatusUpdated::class, function (ComplaintStatusUpdated $mail) use ($ticket) {
            return $mail->hasTo('pelapor@example.test')
                && $mail->ticketNumber === $ticket->ticket_number
                && $mail->statusLabel === ComplaintStatus::Verified->label();
        });
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $ticket = ComplaintTicket::factory()->create();

        $this->actingAs($this->admin())
            ->patch(route('admin.complaints.status.update', $ticket), [
                'status' => ComplaintStatus::Resolved->value,
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(ComplaintStatus::Received, $ticket->refresh()->status);
        $this->assertDatabaseCount('complaint_status_histories', 0);
    }

    public function test_admin_can_add_follow_up_without_changing_original_report(): void
    {
        $admin = $this->admin();
        $ticket = ComplaintTicket::factory()->create([
            'chronology' => 'Laporan asli yang harus tetap utuh.',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.complaints.follow-ups.store', $ticket), [
                'note' => 'Petugas melakukan pemeriksaan lokasi.',
            ])
            ->assertSessionHas('success');

        $this->assertSame('Laporan asli yang harus tetap utuh.', $ticket->refresh()->chronology);
        $this->assertDatabaseHas('complaint_follow_ups', [
            'complaint_ticket_id' => $ticket->id,
            'created_by' => $admin->id,
            'note' => 'Petugas melakukan pemeriksaan lokasi.',
        ]);
    }

    public function test_follow_up_requires_meaningful_note(): void
    {
        $ticket = ComplaintTicket::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.complaints.follow-ups.store', $ticket), ['note' => ''])
            ->assertSessionHasErrors('note');

        $this->assertDatabaseCount('complaint_follow_ups', 0);
    }

    public function test_admin_can_download_private_attachment_with_safe_headers(): void
    {
        $ticket = $this->ticketWithAttachment();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.complaints.attachment.download', $ticket));

        $response->assertOk()
            ->assertHeader('x-content-type-options', 'nosniff');
        $this->assertStringContainsString('private', (string) $response->headers->get('cache-control'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('cache-control'));
    }

    public function test_missing_attachment_returns_not_found(): void
    {
        $ticket = ComplaintTicket::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.complaints.attachment.download', $ticket))
            ->assertNotFound();
    }

    public function test_detail_page_escapes_untrusted_original_report(): void
    {
        $ticket = ComplaintTicket::factory()->create([
            'chronology' => '<script>alert("x")</script>Baris kedua',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.complaints.show', $ticket))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;Baris kedua', false)
            ->assertDontSee('<script>alert("x")</script>', false);
    }

    private function ticketWithAttachment(): ComplaintTicket
    {
        $path = 'complaints/attachments/test/bukti.pdf';
        Storage::disk('local')->put($path, 'private evidence');

        return ComplaintTicket::factory()->create([
            'attachment_original_name' => 'bukti.pdf',
            'attachment_stored_path' => $path,
            'attachment_mime_type' => 'application/pdf',
            'attachment_size' => 100,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_active' => true]);
    }
}
