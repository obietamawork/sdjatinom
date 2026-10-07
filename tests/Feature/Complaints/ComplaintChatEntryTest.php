<?php

namespace Tests\Feature\Complaints;

use App\Enums\ComplaintChatEntryAction;
use App\Enums\ComplaintChatEntryState;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class ComplaintChatEntryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([PreventRequestForgery::class, ThrottleRequests::class]);
    }

    public function test_complaint_entry_is_exposed_through_the_single_global_chatbot(): void
    {
        $this->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('data-chatbot-tool="complaint_submission"', false)
            ->assertDontSee('Isi Pengaduan dengan Panduan Chat');
    }

    public function test_anonymous_entry_requires_explicit_confirmation_before_ticket_creation(): void
    {
        $this->postJson(route('chatbot.complaint.entry'), ['action' => ComplaintChatEntryAction::Start->value])
            ->assertOk()
            ->assertJsonPath('state', ComplaintChatEntryState::Collecting->value);
        $this->postJson(route('chatbot.complaint.entry'), ['message' => 'Pengaduan'])->assertOk();
        $this->postJson(route('chatbot.complaint.entry'), ['action' => ComplaintChatEntryAction::Anonymous->value])->assertOk();
        $this->postJson(route('chatbot.complaint.entry'), ['message' => 'Pembelajaran'])->assertOk();
        $this->postJson(route('chatbot.complaint.entry'), ['message' => 'Jadwal belajar'])->assertOk();
        $this->postJson(route('chatbot.complaint.entry'), ['message' => 'Mohon penjelasan mengenai jadwal belajar yang berubah.'])->assertOk();

        $this->assertDatabaseCount('complaint_tickets', 0);
        $this->postJson(route('chatbot.complaint.entry'), ['action' => ComplaintChatEntryAction::Confirm->value])
            ->assertOk()
            ->assertJsonPath('redirect_url', route('complaints.success'));

        $this->assertDatabaseCount('complaint_tickets', 1);
        $this->assertDatabaseHas('complaint_tickets', ['is_anonymous' => true, 'name' => null, 'contact' => null]);
        $this->assertNotNull(session('complaints.submitted_tracking_token'));
    }

    public function test_identified_entry_requires_name_and_can_skip_email(): void
    {
        $this->start();
        $this->postJson(route('chatbot.complaint.entry'), ['message' => 'Saran'])->assertOk();
        $this->postJson(route('chatbot.complaint.entry'), ['action' => ComplaintChatEntryAction::Identified->value])->assertOk();
        $this->postJson(route('chatbot.complaint.entry'), ['action' => ComplaintChatEntryAction::Skip->value])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('action');
        $this->postJson(route('chatbot.complaint.entry'), ['message' => 'Orang Tua Siswa'])->assertOk();
        $this->postJson(route('chatbot.complaint.entry'), ['action' => ComplaintChatEntryAction::Skip->value])->assertOk();
        $this->postJson(route('chatbot.complaint.entry'), ['message' => 'Pelayanan Sekolah'])->assertOk();
        $this->postJson(route('chatbot.complaint.entry'), ['message' => 'Saran jam pelayanan'])->assertOk();
        $this->postJson(route('chatbot.complaint.entry'), ['message' => 'Saya mengusulkan informasi jam pelayanan diperbarui secara berkala.'])
            ->assertJsonPath('state', ComplaintChatEntryState::Review->value);
    }

    public function test_chat_does_not_accept_attachment_or_unknown_action(): void
    {
        $this->postJson(route('chatbot.complaint.entry'), ['action' => 'upload_document'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('action');
        $this->postJson(route('chatbot.complaint.entry'), ['message' => 'data:image/png;base64,secret'])
            ->assertUnprocessable();
        $this->assertDatabaseCount('complaint_tickets', 0);
    }

    public function test_cancel_clears_entry_without_creating_ticket(): void
    {
        $this->start();
        $this->postJson(route('chatbot.complaint.entry'), ['action' => ComplaintChatEntryAction::Cancel->value])
            ->assertJsonPath('state', ComplaintChatEntryState::Cancelled->value);
        $this->assertNull(session('complaint_entry'));
        $this->assertDatabaseCount('complaint_tickets', 0);
    }

    private function start(): void
    {
        $this->postJson(route('chatbot.complaint.entry'), ['action' => ComplaintChatEntryAction::Start->value])
            ->assertJsonPath('state', ComplaintChatEntryState::Collecting->value);
    }
}
