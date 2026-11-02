<?php

namespace Tests\Feature;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintSubmissionType;
use App\Models\PpdbPeriod;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicFormAbuseProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Storage::fake('local');
        Mail::fake();
    }

    public function test_public_forms_render_a_hidden_honeypot_field(): void
    {
        PpdbPeriod::factory()->create();

        foreach (['complaints.create', 'ppdb.create'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('name="website"', false)
                ->assertSee('tabindex="-1"', false);
        }
    }

    public function test_complaint_with_filled_honeypot_is_rejected(): void
    {
        $this->post(route('complaints.store'), $this->complaintPayload(['website' => 'https://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('complaint_tickets', 0);
        Mail::assertNothingSent();
    }

    public function test_complaint_with_empty_honeypot_is_accepted(): void
    {
        $this->post(route('complaints.store'), $this->complaintPayload(['website' => '']))
            ->assertRedirect(route('complaints.success'));

        $this->assertDatabaseCount('complaint_tickets', 1);
    }

    public function test_ppdb_draft_with_filled_honeypot_is_rejected(): void
    {
        PpdbPeriod::factory()->create();

        $this->post(route('ppdb.store'), $this->ppdbPayload(['website' => 'spam']))
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('ppdb_applicants', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_public_submission_routes_are_rate_limited(): void
    {
        $expected = [
            'complaints.store' => 'throttle:10,10',
            'ppdb.store' => 'throttle:30,10',
            'ppdb.submit' => 'throttle:30,10',
            'chatbot.school' => 'throttle:20,1',
        ];

        foreach ($expected as $name => $middleware) {
            $this->assertContains($middleware, Route::getRoutes()->getByName($name)->gatherMiddleware(), $name);
        }
    }

    public function test_complaint_flood_from_one_address_is_blocked(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('complaints.store'), $this->complaintPayload())
                ->assertRedirect(route('complaints.success'));
        }

        $this->post(route('complaints.store'), $this->complaintPayload())->assertStatus(429);
        $this->assertDatabaseCount('complaint_tickets', 10);
    }

    private function complaintPayload(array $overrides = []): array
    {
        return array_merge([
            'submission_type' => ComplaintSubmissionType::Complaint->value,
            'is_anonymous' => '1',
            'category' => ComplaintCategory::Facilities->value,
            'title' => 'Kerusakan fasilitas sekolah',
            'chronology' => 'Pada hari Senin ditemukan kerusakan pada fasilitas di halaman sekolah.',
            'acknowledgement' => '1',
        ], $overrides);
    }

    private function ppdbPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Ananda Jatinom',
            'nisn' => '1234567890',
            'nik' => '3312345678901234',
            'gender' => 'L',
            'birth_place' => 'Wonogiri',
            'birth_date' => '2019-05-12',
            'address' => 'Jatinom, Kabupaten Wonogiri',
            'guardian_name' => 'Budi Jatinom',
            'guardian_relationship' => 'Ayah',
            'guardian_phone' => '081234567890',
            'family_card' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
            'birth_certificate' => UploadedFile::fake()->image('akta.png', 800, 1000),
        ], $overrides);
    }
}
