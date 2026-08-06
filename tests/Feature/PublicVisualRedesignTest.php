<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicVisualRedesignTest extends TestCase
{
    use RefreshDatabase;

    // ================================================================
    // Navbar — Menu Grouping
    // ================================================================

    public function test_navbar_has_dropdown_groups(): void
    {
        // Create a published page so 'Profil Sekolah' nav link appears
        Page::factory()->published()->create([
            'slug' => 'profil-sekolah',
            'show_in_navigation' => true,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        // Nav group labels
        $response->assertSee('Profil Sekolah');
        $response->assertSee('Informasi');
        $response->assertSee('Direktori');
        $response->assertSee('Galeri');
    }

    public function test_all_routes_still_accessible_via_nav(): void
    {
        $routes = [
            route('home'),
            route('posts.index'),
            route('announcements.index'),
            route('agendas.index'),
            route('staff-members.index'),
            route('facilities.index'),
            route('achievements.index'),
            route('downloads.index'),
            route('photo-gallery.index'),
            route('video-gallery.index'),
            route('contact.index'),
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
        }
    }

    public function test_profile_page_routes_accessible(): void
    {
        // Create a published page for profil-sekolah
        $page = Page::factory()->published()->create([
            'slug' => 'profil-sekolah',
            'show_in_navigation' => true,
        ]);

        $response = $this->get(route('pages.show', $page));
        $response->assertStatus(200);
    }

    // ================================================================
    // Navbar — Brand Fallback
    // ================================================================

    public function test_brand_fallback_is_human_readable(): void
    {
        // With no settings row, fallback should show school name
        $response = $this->get('/');
        $response->assertSee('SD Negeri 1 Jatinom');
    }

    public function test_brand_uses_short_name_when_available(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Negeri 1 Jatinom',
            'school_short_name' => 'SDN 1 Jatinom',
        ]);

        // Clear cached settings
        Cache::forget('site_settings_main');

        $response = $this->get('/');
        $response->assertSee('SDN 1 Jatinom');
    }

    // ================================================================
    // Footer — No Placeholder Data
    // ================================================================

    public function test_footer_does_not_show_phone_placeholder(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'Test School',
            'phone' => null,
            'email' => null,
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get('/');
        $response->assertDontSee('Telepon: —');
        $response->assertDontSee('Email: —');
    }

    public function test_footer_does_not_show_social_placeholder_text(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'Test School',
            'facebook_url' => null,
            'instagram_url' => null,
            'youtube_url' => null,
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get('/');
        $response->assertDontSee('tautan media sosial akan ditambahkan');
    }

    public function test_footer_shows_social_section_when_links_exist(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'Test School',
            'facebook_url' => 'https://facebook.com/test',
            'instagram_url' => null,
            'youtube_url' => null,
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get('/');
        $response->assertSee('Ikuti Kami');
    }

    public function test_footer_hides_social_section_when_no_links(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'Test School',
            'facebook_url' => null,
            'instagram_url' => null,
            'youtube_url' => null,
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get('/');
        $response->assertDontSee('Ikuti Kami');
    }

    // ================================================================
    // Homepage — No Large Empty Sections
    // ================================================================

    public function test_homepage_does_not_render_empty_news_section(): void
    {
        $response = $this->get('/');
        $response->assertDontSee('Belum ada berita yang tersedia');
    }

    public function test_homepage_does_not_render_empty_announcement_section(): void
    {
        $response = $this->get('/');
        $response->assertDontSee('Belum ada pengumuman yang sedang berlaku');
    }

    public function test_homepage_does_not_render_empty_agenda_section(): void
    {
        $response = $this->get('/');
        $response->assertDontSee('Belum ada agenda mendatang');
    }

    public function test_homepage_does_not_render_fallback_highlights(): void
    {
        $response = $this->get('/');
        $response->assertDontSee('Sorotan sekolah akan segera ditambahkan');
    }

    // ================================================================
    // Homepage — Quick Links (Always 8)
    // ================================================================

    public function test_homepage_has_eight_quick_links(): void
    {
        // Create a published page so 'Profil Sekolah' link is visible
        Page::factory()->published()->create([
            'slug' => 'profil-sekolah',
            'show_in_navigation' => true,
        ]);

        $response = $this->get('/');

        // All 8 quick link labels
        $links = [
            'Profil Sekolah',
            'Berita',
            'Pengumuman',
            'Agenda',
            'Guru',
            'Fasilitas',
            'Prestasi',
            'Unduhan',
        ];

        foreach ($links as $link) {
            $response->assertSee($link);
        }
    }

    // ================================================================
    // Homepage — Highlights Only When Data Exists
    // ================================================================

    public function test_highlights_section_shown_when_data_exists(): void
    {
        // Create an achievement so highlights have data
        Achievement::factory()->published()->featured()->create([
            'title' => 'Juara 1',
        ]);

        $response = $this->get('/');
        $response->assertSee('Sorotan Sekolah');
        $response->assertSee('Prestasi');
    }

    public function test_highlights_section_hidden_when_no_data(): void
    {
        $response = $this->get('/');
        $response->assertDontSee('Sorotan Sekolah');
    }

    // ================================================================
    // Dedicated Empty States
    // ================================================================

    public function test_announcements_empty_state_shows(): void
    {
        $response = $this->get(route('announcements.index'));
        $response->assertSee('Belum ada pengumuman');
    }

    public function test_posts_empty_state_shows(): void
    {
        $response = $this->get(route('posts.index'));
        $response->assertSee('Belum ada berita');
    }

    public function test_agendas_empty_state_shows(): void
    {
        $response = $this->get(route('agendas.index'));
        $response->assertSee('Belum ada agenda mendatang');
    }

    // ================================================================
    // Safe Rendering
    // ================================================================

    public function test_safe_rendering_persists(): void
    {
        // Create a published post with safe content
        $category = Category::factory()->create(['is_active' => true]);
        $post = Post::factory()->published()->create([
            'category_id' => $category->id,
            'title' => 'Safe Render Test',
            'content' => "Line 1\nLine 2\n<script>alert('xss')</script>",
        ]);

        $response = $this->get(route('posts.show', $post));
        // Content is escaped, so <script> should NOT appear raw
        $response->assertDontSee('<script>', false);
    }

    // ================================================================
    // No Stock Images
    // ================================================================

    public function test_no_stock_image_urls_in_homepage(): void
    {
        $response = $this->get('/');
        $response->assertDontSee('unsplash.com');
        $response->assertDontSee('placeholder.com');
        $response->assertDontSee('via.placeholder.com');
        $response->assertDontSee('picsum.photos');
    }

    // ================================================================
    // Phase 2 & 3 Routes Intact
    // ================================================================

    public function test_phase_two_three_routes_still_work(): void
    {
        // Admin login page loads
        $this->get(route('admin.login'))->assertStatus(200);
        // Phase 2 pages are accessible
        $this->get('/')->assertStatus(200);
    }

    // ================================================================
    // Breadcrumb Present
    // ================================================================

    public function test_breadcrumb_appears_on_internal_pages(): void
    {
        $response = $this->get(route('posts.index'));
        $response->assertSee('Beranda');
        $response->assertSee('Berita');
    }
}
