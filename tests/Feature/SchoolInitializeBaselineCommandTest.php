<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolInitializeBaselineCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_verified_settings_and_core_drafts(): void
    {
        $this->artisan('school:initialize-baseline')->assertExitCode(0);

        $this->assertDatabaseHas('site_settings', [
            'setting_key' => 'main',
            'school_name' => 'SD Negeri 1 Jatinom',
            'school_short_name' => 'SDN 1 Jatinom',
        ]);
        $this->assertSame(4, Page::query()->count());
        $this->assertSame(4, Page::query()->where('status', PageStatus::Draft)->count());
    }

    public function test_command_is_idempotent_and_preserves_existing_settings(): void
    {
        SiteSetting::query()->create([
            'setting_key' => 'main',
            'school_name' => 'SD Negeri 1 Jatinom',
            'school_short_name' => 'Nama Singkat Resmi',
            'footer_text' => 'Teks resmi yang sudah diperiksa.',
        ]);

        $this->artisan('school:initialize-baseline')->assertExitCode(0);
        $this->artisan('school:initialize-baseline')->assertExitCode(0);

        $settings = SiteSetting::query()->where('setting_key', 'main')->firstOrFail();
        $this->assertSame('Nama Singkat Resmi', $settings->school_short_name);
        $this->assertSame('Teks resmi yang sudah diperiksa.', $settings->footer_text);
        $this->assertSame(1, SiteSetting::query()->count());
        $this->assertSame(4, Page::query()->count());
    }
}
