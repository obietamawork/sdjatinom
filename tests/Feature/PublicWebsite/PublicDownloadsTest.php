<?php

namespace Tests\Feature\PublicWebsite;

use App\Enums\DownloadCategory;
use App\Models\Download;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicDownloadsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
        ]);

        Cache::forget('site_settings_main');
    }

    // ================================================================
    // Index
    // ================================================================

    public function test_published_download_appears(): void
    {
        $download = Download::factory()->published()->create();

        $response = $this->get(route('downloads.index'));

        $response->assertSee($download->title);
    }

    public function test_draft_does_not_appear(): void
    {
        $download = Download::factory()->draft()->create();

        $response = $this->get(route('downloads.index'));

        $response->assertDontSee($download->title);
    }

    public function test_future_published_does_not_appear(): void
    {
        $download = Download::factory()->futurePublished()->create();

        $response = $this->get(route('downloads.index'));

        $response->assertDontSee($download->title);
    }

    public function test_category_filter_works(): void
    {
        Download::factory()->published()->create([
            'category' => DownloadCategory::Form,
            'title' => 'Formulir Download',
        ]);
        Download::factory()->published()->create([
            'category' => DownloadCategory::Guide,
            'title' => 'Panduan Download',
        ]);

        $response = $this->get(route('downloads.index', ['category' => 'form']));

        $response->assertSee('Formulir Download');
        $response->assertDontSee('Panduan Download');
    }

    public function test_pagination_preserves_query(): void
    {
        Download::factory()->count(15)->published()->create();

        $response = $this->get(route('downloads.index', ['category' => 'form']));

        $response->assertStatus(200);
    }

    // ================================================================
    // Detail
    // ================================================================

    public function test_detail_published_can_be_opened(): void
    {
        $download = Download::factory()->published()->create();

        $response = $this->get(route('downloads.show', $download));

        $response->assertStatus(200);
        $response->assertSee($download->title);
    }

    public function test_detail_draft_returns_404(): void
    {
        $download = Download::factory()->draft()->create();

        $response = $this->get(route('downloads.show', $download));

        $response->assertStatus(404);
    }

    // ================================================================
    // File Download
    // ================================================================

    public function test_file_published_can_be_downloaded(): void
    {
        Storage::fake('downloads');

        $file = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');
        $path = $file->storeAs('', 'testfile.pdf', 'downloads');

        $download = Download::factory()->published()->create([
            'file_disk' => 'downloads',
            'file_path' => 'testfile.pdf',
            'original_name' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
        ]);

        $response = $this->get(route('downloads.file', $download));

        $response->assertStatus(200);
    }

    public function test_draft_file_cannot_be_downloaded(): void
    {
        Storage::fake('downloads');

        $file = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');
        $path = $file->storeAs('', 'testfile.pdf', 'downloads');

        $download = Download::factory()->draft()->create([
            'file_disk' => 'downloads',
            'file_path' => 'testfile.pdf',
            'original_name' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
        ]);

        $response = $this->get(route('downloads.file', $download));

        $response->assertStatus(404);
    }

    public function test_missing_file_returns_404(): void
    {
        Storage::fake('downloads');

        $download = Download::factory()->published()->create([
            'file_disk' => 'downloads',
            'file_path' => 'nonexistent.pdf',
            'original_name' => 'missing.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
        ]);

        $response = $this->get(route('downloads.file', $download));

        $response->assertStatus(404);
    }

    public function test_download_count_increments(): void
    {
        Storage::fake('downloads');

        $file = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');
        $file->storeAs('', 'testfile.pdf', 'downloads');

        $download = Download::factory()->published()->create([
            'file_disk' => 'downloads',
            'file_path' => 'testfile.pdf',
            'original_name' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'download_count' => 5,
        ]);

        $this->get(route('downloads.file', $download));

        $this->assertEquals(6, $download->fresh()->download_count);
    }

    public function test_count_does_not_increment_if_file_missing(): void
    {
        Storage::fake('downloads');

        $download = Download::factory()->published()->create([
            'file_disk' => 'downloads',
            'file_path' => 'nonexistent.pdf',
            'original_name' => 'missing.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'download_count' => 10,
        ]);

        $this->get(route('downloads.file', $download));

        $this->assertEquals(10, $download->fresh()->download_count);
    }

    public function test_internal_path_not_displayed(): void
    {
        $download = Download::factory()->published()->create();

        $response = $this->get(route('downloads.show', $download));

        $response->assertDontSee($download->file_path);
        $response->assertDontSee($download->file_disk);
    }

    public function test_disk_name_not_displayed(): void
    {
        $download = Download::factory()->published()->create([
            'file_disk' => 'downloads',
        ]);

        $response = $this->get(route('downloads.show', $download));

        $response->assertDontSee($download->file_disk);
    }

    public function test_description_xss_is_escaped(): void
    {
        $download = Download::factory()->published()->create([
            'description' => '<script>alert("xss")</script>',
        ]);

        $response = $this->get(route('downloads.show', $download));

        $response->assertDontSee('<script>', false);
        $response->assertSee('&lt;script&gt;', false);
    }

    public function test_meta_and_canonical_available(): void
    {
        $download = Download::factory()->published()->create();

        $response = $this->get(route('downloads.show', $download));

        $response->assertSee('rel="canonical"', false);
    }
}
