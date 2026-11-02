<?php

namespace Tests\Feature\Ppdb;

use App\Enums\PpdbApplicantStatus;
use App\Models\PpdbApplicant;
use App\Models\PpdbPeriod;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbDraftPruningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Storage::fake('local');
        config(['ppdb.draft_ttl_hours' => 48]);
    }

    public function test_abandoned_draft_and_its_private_documents_are_pruned(): void
    {
        $draft = $this->createDraftWithDocuments();
        $paths = $draft->documents->pluck('stored_path')->all();
        $this->assertCount(2, $paths);

        $this->travel(49)->hours();
        $this->artisan('model:prune', ['--model' => [PpdbApplicant::class]])->assertSuccessful();

        $this->assertModelMissing($draft);
        $this->assertDatabaseCount('ppdb_documents', 0);
        foreach ($paths as $path) {
            Storage::disk('local')->assertMissing($path);
        }
    }

    public function test_recent_drafts_and_submitted_applications_are_kept(): void
    {
        $recentDraft = $this->createDraftWithDocuments();
        $submitted = PpdbApplicant::factory()->submitted()->create();
        $submitted->forceFill(['updated_at' => now()->subYear()])->saveQuietly();

        $this->travel(47)->hours();
        $this->artisan('model:prune', ['--model' => [PpdbApplicant::class]])->assertSuccessful();

        $this->assertModelExists($recentDraft);
        $this->assertModelExists($submitted);
        $this->assertSame(PpdbApplicantStatus::Submitted, $submitted->fresh()->status);
        foreach ($recentDraft->documents as $document) {
            Storage::disk('local')->assertExists($document->stored_path);
        }
    }

    public function test_pruning_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'model:prune'));

        $this->assertCount(1, $events);
        $this->assertSame('0 0 * * *', $events->first()->expression);
    }

    private function createDraftWithDocuments(): PpdbApplicant
    {
        PpdbPeriod::factory()->create();

        $this->post(route('ppdb.store'), [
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
        ])->assertRedirect(route('ppdb.review'));

        $this->flushSession();

        return PpdbApplicant::query()->with('documents')->latest('id')->firstOrFail();
    }
}
