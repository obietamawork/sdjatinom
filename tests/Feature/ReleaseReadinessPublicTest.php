<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ReleaseReadinessPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_html_responses_include_security_headers(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertHeaderMissing('X-Powered-By');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=()');
        $response->assertHeader('Content-Security-Policy');
    }

    public function test_https_enforcement_uses_configured_application_url(): void
    {
        Config::set('security.force_https', true);
        Config::set('app.url', 'https://sekolah.test');

        $this->get('http://localhost/kontak?from=test')
            ->assertStatus(308)
            ->assertRedirect('https://sekolah.test/kontak?from=test');
    }

    public function test_https_enforcement_accepts_forwarded_https(): void
    {
        Config::set('security.force_https', true);
        Config::set('app.url', 'https://sekolah.test');

        $this->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://localhost/kontak')
            ->assertOk();
    }

    public function test_localized_404_page_is_safe_and_noindex(): void
    {
        $this->get('/alamat-yang-tidak-tersedia')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('noindex,nofollow', false)
            ->assertDontSee('Stack trace');
    }

    public function test_privacy_page_is_public_and_contains_no_invented_retention_duration(): void
    {
        $this->get(route('privacy.index'))
            ->assertOk()
            ->assertSee('Kebijakan Privasi')
            ->assertSee('setelah disahkan oleh sekolah')
            ->assertDontSee('tahun penyimpanan');
    }

    public function test_sitemap_contains_public_content_and_excludes_drafts(): void
    {
        $published = Page::factory()->create([
            'slug' => 'halaman-publik',
            'status' => PageStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
        $draft = Page::factory()->create([
            'slug' => 'halaman-draf',
            'status' => PageStatus::Draft,
            'published_at' => null,
        ]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('pages.show', $published), false)
            ->assertDontSee(route('pages.show', $draft), false)
            ->assertSee(route('privacy.index'), false);
    }

    public function test_robots_blocks_sensitive_routes_and_points_to_sitemap(): void
    {
        $this->get(route('robots'))
            ->assertOk()
            ->assertSee('Disallow: /admin', false)
            ->assertSee('Disallow: /ppdb/lacak', false)
            ->assertSee(route('sitemap'), false);
    }

    public function test_favicon_is_a_non_empty_ico_file(): void
    {
        $path = public_path('favicon.ico');

        $this->assertFileExists($path);
        $this->assertGreaterThan(100, filesize($path));
        $this->assertSame("\x00\x00\x01\x00", file_get_contents($path, false, null, 0, 4));
    }
}
