<?php

namespace Tests\Feature;

use App\Enums\AiFeature;
use App\Enums\ComplaintStatus;
use App\Enums\PpdbApplicantStatus;
use App\Enums\PpdbDocumentType;
use App\Models\AiUsageLog;
use App\Models\ComplaintTicket;
use App\Models\PpdbApplicant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataRetentionCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_unconfigured_policy_does_not_delete_data(): void
    {
        $applicant = PpdbApplicant::factory()->submitted()->create([
            'status' => PpdbApplicantStatus::Accepted,
            'submitted_at' => now()->subYears(2),
        ]);

        $this->artisan('data:retention')
            ->expectsOutputToContain('Belum ada durasi retensi yang disetujui')
            ->assertSuccessful();

        $this->assertDatabaseHas('ppdb_applicants', ['id' => $applicant->id]);
    }

    public function test_audit_mode_reports_candidates_without_deleting_them(): void
    {
        config()->set('retention.ppdb_days', 365);

        $applicant = PpdbApplicant::factory()->submitted()->create([
            'status' => PpdbApplicantStatus::Rejected,
            'submitted_at' => now()->subDays(400),
        ]);

        $this->artisan('data:retention')
            ->expectsOutputToContain('Mode audit: tidak ada data yang dihapus.')
            ->assertSuccessful();

        $this->assertDatabaseHas('ppdb_applicants', ['id' => $applicant->id]);
    }

    public function test_execution_requires_exact_confirmation_phrase(): void
    {
        config()->set('retention.ai_usage_days', 30);
        $log = $this->oldAiUsageLog();

        $this->artisan('data:retention', ['--execute' => true, '--confirm' => 'salah'])
            ->expectsOutputToContain('Penghapusan dibatalkan')
            ->assertFailed();

        $this->assertDatabaseHas('ai_usage_logs', ['id' => $log->id]);
    }

    public function test_execution_deletes_only_old_terminal_records_and_private_files(): void
    {
        Storage::fake('local');
        config()->set('retention.ppdb_days', 365);
        config()->set('retention.complaint_days', 180);
        config()->set('retention.ai_usage_days', 30);

        $oldApplicant = PpdbApplicant::factory()->submitted()->create([
            'status' => PpdbApplicantStatus::Accepted,
            'submitted_at' => now()->subDays(400),
        ]);
        $activeApplicant = PpdbApplicant::factory()->submitted()->create([
            'status' => PpdbApplicantStatus::UnderReview,
            'submitted_at' => now()->subDays(400),
        ]);
        $oldApplicant->documents()->create([
            'type' => PpdbDocumentType::FamilyCard,
            'original_name' => 'dokumen.pdf',
            'stored_path' => 'ppdb/documents/old.pdf',
            'mime_type' => 'application/pdf',
            'size' => 100,
        ]);
        Storage::disk('local')->put('ppdb/documents/old.pdf', 'private');

        $oldComplaint = ComplaintTicket::factory()->create([
            'status' => ComplaintStatus::Resolved,
            'submitted_at' => now()->subDays(200),
            'attachment_stored_path' => 'complaints/attachments/old.pdf',
        ]);
        $activeComplaint = ComplaintTicket::factory()->create([
            'status' => ComplaintStatus::InProgress,
            'submitted_at' => now()->subDays(200),
        ]);
        Storage::disk('local')->put('complaints/attachments/old.pdf', 'private');

        $oldLog = $this->oldAiUsageLog();
        $newLog = $this->oldAiUsageLog(now()->subDays(2));

        $this->artisan('data:retention', [
            '--execute' => true,
            '--confirm' => 'HAPUS-PERMANEN',
        ])->assertSuccessful();

        $this->assertDatabaseMissing('ppdb_applicants', ['id' => $oldApplicant->id]);
        $this->assertDatabaseHas('ppdb_applicants', ['id' => $activeApplicant->id]);
        $this->assertDatabaseMissing('complaint_tickets', ['id' => $oldComplaint->id]);
        $this->assertDatabaseHas('complaint_tickets', ['id' => $activeComplaint->id]);
        $this->assertDatabaseMissing('ai_usage_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('ai_usage_logs', ['id' => $newLog->id]);
        Storage::disk('local')->assertMissing('ppdb/documents/old.pdf');
        Storage::disk('local')->assertMissing('complaints/attachments/old.pdf');
    }

    private function oldAiUsageLog(mixed $createdAt = null): AiUsageLog
    {
        $log = AiUsageLog::query()->create([
            'request_uuid' => fake()->uuid(),
            'feature' => AiFeature::SchoolChatbot->value,
            'provider' => 'openrouter',
            'model' => 'safe-model',
            'status' => 'success',
            'fallback_used' => false,
        ]);

        $timestamp = $createdAt ?? now()->subDays(40);
        $log->timestamps = false;
        $log->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->save();

        return $log;
    }
}
