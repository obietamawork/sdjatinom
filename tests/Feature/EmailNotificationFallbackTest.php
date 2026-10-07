<?php

namespace Tests\Feature;

use App\Models\ComplaintTicket;
use App\Models\PpdbApplicant;
use App\Services\Complaints\ComplaintEmailNotificationService;
use App\Services\Ppdb\PpdbEmailNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class EmailNotificationFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_ppdb_submission_remains_successful_when_mail_transport_fails(): void
    {
        $applicant = PpdbApplicant::factory()->submitted()->create([
            'guardian_email' => 'wali@example.test',
        ]);
        Log::spy();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Transport unavailable'));

        $sent = app(PpdbEmailNotificationService::class)
            ->sendSubmissionReceived($applicant, 'ABCDEFGH12345678');

        $this->assertFalse($sent);
        $this->assertDatabaseHas('ppdb_applicants', ['id' => $applicant->id]);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_complaint_submission_remains_successful_when_mail_transport_fails(): void
    {
        $ticket = ComplaintTicket::factory()->create([
            'is_anonymous' => false,
            'contact' => 'pelapor@example.test',
        ]);
        Log::spy();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Transport unavailable'));

        $sent = app(ComplaintEmailNotificationService::class)
            ->sendSubmissionReceived($ticket, 'ABCDEFGH12345678');

        $this->assertFalse($sent);
        $this->assertDatabaseHas('complaint_tickets', ['id' => $ticket->id]);
        Log::shouldHaveReceived('warning')->once();
    }
}
