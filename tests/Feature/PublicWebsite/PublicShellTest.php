<?php

namespace Tests\Feature\PublicWebsite;

use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicShellTest extends TestCase
{
    use RefreshDatabase;

    private function createSiteSettings(array $overrides = []): SiteSetting
    {
        return SiteSetting::create(array_merge([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
        ], $overrides));
    }

    public function test_skip_link_is_present(): void
    {
        $response = $this->get('/');

        $response->assertSee('class="skip-link"', escape: false);
        $response->assertSee('Langsung ke konten utama');
    }

    public function test_main_landmark_has_target(): void
    {
        $response = $this->get('/');

        $response->assertSee('id="main-content"', escape: false);
    }

    public function test_navbar_uses_site_settings(): void
    {
        $this->createSiteSettings([
            'school_name' => 'SD Testing',
        ]);

        $response = $this->get('/');

        $response->assertSee('SD Testing');
    }

    public function test_footer_uses_site_settings(): void
    {
        $this->createSiteSettings([
            'school_name' => 'SD Testing',
            'footer_text' => 'Footer kustom',
        ]);

        $response = $this->get('/');

        $response->assertSee('Footer kustom');
    }

    public function test_meta_description_is_present(): void
    {
        $this->createSiteSettings([
            'meta_description' => 'Deskripsi meta kustom',
        ]);

        $response = $this->get('/');

        $response->assertSee('Deskripsi meta kustom', escape: false);
    }

    public function test_breadcrumb_has_accessible_label(): void
    {
        $page = Page::factory()->create([
            'status' => 'published',
            'published_at' => now(),
            'title' => 'Profil Sekolah',
            'slug' => 'profil-sekolah',
        ]);

        $response = $this->get(route('pages.show', $page));

        $response->assertSee('aria-label="Breadcrumb"', escape: false);
    }

    public function test_empty_state_is_safe(): void
    {
        $response = $this->get('/berita');

        $response->assertSee('Belum ada berita');
    }

    public function test_external_links_have_secure_rel(): void
    {
        $this->createSiteSettings([
            'facebook_url' => 'https://facebook.com/test',
            'instagram_url' => 'https://instagram.com/test',
            'youtube_url' => 'https://youtube.com/test',
        ]);

        $response = $this->get('/');

        // Check that social links have rel="noopener noreferrer"
        $response->assertSee('rel="noopener noreferrer"', escape: false);
    }

    public function test_click_to_load_video_has_no_iframe_initial_load(): void
    {
        $response = $this->get('/galeri-video');

        $response->assertDontSee('<iframe', escape: false);
    }

    public function test_phase2_and_phase3_routes_still_available(): void
    {
        // Phase 2 routes
        $this->get('/berita')->assertStatus(200);
        $this->get('/pengumuman')->assertStatus(200);
        $this->get('/agenda')->assertStatus(200);
        $this->get('/guru-dan-staf')->assertStatus(200);
        $this->get('/fasilitas')->assertStatus(200);
        $this->get('/prestasi')->assertStatus(200);
        $this->get('/unduhan')->assertStatus(200);

        // Phase 3 routes
        $this->get('/galeri-foto')->assertStatus(200);
        $this->get('/galeri-video')->assertStatus(200);
    }
}
