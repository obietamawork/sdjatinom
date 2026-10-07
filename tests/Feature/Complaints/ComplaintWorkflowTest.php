<?php

namespace Tests\Feature\Complaints;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintSubmissionType;
use App\Mail\ComplaintSubmissionReceived;
use App\Models\ComplaintTicket;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Storage::fake('local');
        Mail::fake();
    }

    public function test_public_information_and_form_pages_are_available(): void
    {
        $this->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('Kritik, Saran, dan Pengaduan')
            ->assertSee('Isi Formulir');

        $this->get(route('complaints.create'))
            ->assertOk()
            ->assertSee('Kirim Laporan')
            ->assertSee('Anonim');
    }

    public function test_public_tracking_form_is_available(): void
    {
        $this->get(route('complaints.tracking'))
            ->assertOk()
            ->assertSee('Lacak Status Pengaduan')
            ->assertSee('Nomor tiket')
            ->assertSee('Kode tracking');
    }

    public function test_submission_requires_server_side_validation(): void
    {
        $this->post(route('complaints.store'), [])
            ->assertSessionHasErrors([
                'submission_type', 'is_anonymous', 'category', 'title', 'chronology', 'acknowledgement',
            ]);

        $this->assertDatabaseCount('complaint_tickets', 0);
    }

    public function test_identified_submission_requires_name_but_contact_is_optional(): void
    {
        $payload = $this->validPayload(['is_anonymous' => '0', 'name' => null, 'contact' => null]);

        $this->post(route('complaints.store'), $payload)->assertSessionHasErrors('name');

        $payload['name'] = 'Wali Murid';
        $this->post(route('complaints.store'), $payload)->assertRedirect(route('complaints.success'));

        $this->assertDatabaseHas('complaint_tickets', [
            'is_anonymous' => false,
            'name' => 'Wali Murid',
            'contact' => null,
        ]);
    }

    public function test_anonymous_submission_discards_supplied_identity(): void
    {
        $this->post(route('complaints.store'), $this->validPayload([
            'name' => 'Nama yang tidak boleh tersimpan',
            'contact' => 'pelapor@example.test',
        ]))->assertRedirect(route('complaints.success'));

        $ticket = ComplaintTicket::query()->firstOrFail();
        $this->assertTrue($ticket->is_anonymous);
        $this->assertNull($ticket->name);
        $this->assertNull($ticket->contact);
    }

    public function test_identified_submission_sends_tracking_email_and_rejects_non_email_contact(): void
    {
        $invalid = $this->validPayload([
            'is_anonymous' => '0',
            'name' => 'Wali Murid',
            'contact' => '081234567890',
        ]);
        $this->post(route('complaints.store'), $invalid)->assertSessionHasErrors('contact');

        $this->post(route('complaints.store'), $this->validPayload([
            'is_anonymous' => '0',
            'name' => 'Wali Murid',
            'contact' => 'pelapor@example.test',
        ]))->assertRedirect(route('complaints.success'));

        $ticket = ComplaintTicket::query()->firstOrFail();
        Mail::assertSent(ComplaintSubmissionReceived::class, function (ComplaintSubmissionReceived $mail) use ($ticket) {
            return $mail->hasTo('pelapor@example.test')
                && $mail->ticketNumber === $ticket->ticket_number
                && strlen($mail->trackingToken) === 16;
        });
    }

    public function test_valid_submission_creates_ticket_number_and_initial_history(): void
    {
        $response = $this->post(route('complaints.store'), $this->validPayload());

        $ticket = ComplaintTicket::query()->firstOrFail();
        $response->assertRedirect(route('complaints.success'))
            ->assertSessionHas('complaints.submitted_id', $ticket->id);

        $this->assertSame(sprintf('ADU-%s-%06d', now()->format('Y'), $ticket->id), $ticket->ticket_number);
        $this->assertNotNull($ticket->tracking_token_hash);
        $this->assertSame(16, strlen((string) session('complaints.submitted_tracking_token')));
        $this->assertSame(ComplaintStatus::Received, $ticket->status);
        $this->assertNotNull($ticket->submitted_at);
        $this->assertDatabaseHas('complaint_status_histories', [
            'complaint_ticket_id' => $ticket->id,
            'from_status' => null,
            'to_status' => ComplaintStatus::Received->value,
            'changed_by' => null,
        ]);
    }

    public function test_submitted_complaint_can_be_tracked_from_a_new_session_without_exposing_report(): void
    {
        $this->post(route('complaints.store'), $this->validPayload());
        $ticket = ComplaintTicket::query()->firstOrFail();
        $trackingToken = session('complaints.submitted_tracking_token');

        $this->assertIsString($trackingToken);

        $this->withSession([])
            ->post(route('complaints.track'), [
                'ticket_number' => $ticket->ticket_number,
                'tracking_token' => $trackingToken,
            ])
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee('Baru')
            ->assertDontSee($ticket->title)
            ->assertDontSee($ticket->chronology);
    }

    public function test_complaint_tracking_rejects_wrong_token_without_flashing_secret(): void
    {
        $this->post(route('complaints.store'), $this->validPayload());
        $ticket = ComplaintTicket::query()->firstOrFail();

        $response = $this->withSession([])
            ->post(route('complaints.track'), [
                'ticket_number' => $ticket->ticket_number,
                'tracking_token' => 'AAAAAAAAAAAAAAAA',
            ])
            ->assertRedirect(route('complaints.tracking'))
            ->assertSessionHasErrors(['tracking_token']);

        $this->assertArrayNotHasKey('tracking_token', $response->getSession()->get('_old_input', []));
    }

    public function test_optional_attachment_is_stored_privately(): void
    {
        $payload = $this->validPayload([
            'attachment' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ]);

        $this->post(route('complaints.store'), $payload)->assertRedirect(route('complaints.success'));

        $ticket = ComplaintTicket::query()->firstOrFail();
        $this->assertTrue($ticket->hasAttachment());
        $this->assertStringStartsWith('complaints/attachments/'.$ticket->id.'/', $ticket->attachment_stored_path);
        Storage::disk('local')->assertExists($ticket->attachment_stored_path);
        $this->assertFileDoesNotExist(public_path($ticket->attachment_stored_path));
    }

    public function test_attachment_validation_rejects_invalid_type_and_oversized_file(): void
    {
        $this->post(route('complaints.store'), $this->validPayload([
            'attachment' => UploadedFile::fake()->create('program.exe', 20, 'application/x-msdownload'),
        ]))->assertSessionHasErrors('attachment');

        $this->post(route('complaints.store'), $this->validPayload([
            'attachment' => UploadedFile::fake()->create('bukti.pdf', 8193, 'application/pdf'),
        ]))->assertSessionHasErrors('attachment');

        $this->assertDatabaseCount('complaint_tickets', 0);
    }

    public function test_success_page_is_limited_to_session_ticket(): void
    {
        $ticket = ComplaintTicket::factory()->create(['title' => 'Laporan Session']);

        $this->get(route('complaints.success'))->assertRedirect(route('complaints.index'));

        $this->withSession(['complaints.submitted_id' => $ticket->id])
            ->get(route('complaints.success'))
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee('Laporan Session');
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'submission_type' => ComplaintSubmissionType::Complaint->value,
            'is_anonymous' => '1',
            'name' => null,
            'contact' => null,
            'category' => ComplaintCategory::Facilities->value,
            'title' => 'Kerusakan fasilitas sekolah',
            'chronology' => 'Pada hari Senin ditemukan kerusakan pada fasilitas di halaman sekolah.',
            'acknowledgement' => '1',
        ], $overrides);
    }
}
