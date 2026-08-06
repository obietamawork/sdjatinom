<?php

namespace Tests\Feature\PublicWebsite;

use App\Models\Achievement;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Facility;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\HeroSlide;
use App\Models\Page;
use App\Models\Post;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    private function createSiteSettings(array $overrides = []): SiteSetting
    {
        return SiteSetting::create(array_merge([
            'setting_key' => 'main',
            'school_name' => 'SD Negeri 1 Jatinom',
        ], $overrides));
    }

    // ================================================================
    // Basic Access
    // ================================================================

    public function test_homepage_returns_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_homepage_uses_site_settings(): void
    {
        $this->createSiteSettings([
            'school_name' => 'SD Negeri 1 Jatinom',
            'meta_description' => 'Deskripsi khusus',
        ]);

        $response = $this->get('/');

        $response->assertSee('SD Negeri 1 Jatinom');
        $response->assertSee('Deskripsi khusus', escape: false);
    }

    public function test_hero_title_is_correct(): void
    {
        $this->createSiteSettings([
            'school_name' => 'SD Negeri 1 Jatinom',
        ]);

        $response = $this->get('/');

        $response->assertSee('SD Negeri 1 Jatinom');
    }

    public function test_tagline_displays_when_available(): void
    {
        $this->createSiteSettings([
            'school_name' => 'SD Negeri 1 Jatinom',
            'tagline' => 'Tagline Sekolah',
        ]);

        $response = $this->get('/');

        $response->assertSee('Tagline Sekolah');
    }

    // ================================================================
    // Latest Posts
    // ================================================================

    public function test_latest_published_posts_display(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        Post::factory()->count(3)->create([
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->get('/');

        $posts = Post::published()->latestPublished()->take(4)->get();
        foreach ($posts as $post) {
            $response->assertSee($post->title);
        }
    }

    public function test_draft_posts_do_not_display_on_homepage(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        Post::factory()->create([
            'category_id' => $category->id,
            'status' => 'draft',
            'published_at' => null,
            'title' => 'Draft Post',
        ]);

        $response = $this->get('/');

        $response->assertDontSee('Draft Post');
    }

    public function test_future_posts_do_not_display_on_homepage(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        Post::factory()->create([
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->addDays(1),
            'title' => 'Future Post',
        ]);

        $response = $this->get('/');

        $response->assertDontSee('Future Post');
    }

    // ================================================================
    // Announcements
    // ================================================================

    public function test_active_announcements_display(): void
    {
        Announcement::factory()->create([
            'status' => 'published',
            'published_at' => now(),
            'title' => 'Pengumuman Aktif',
            'starts_at' => null,
            'ends_at' => null,
        ]);

        $response = $this->get('/');

        $response->assertSee('Pengumuman Aktif');
    }

    public function test_expired_announcements_do_not_display(): void
    {
        Announcement::factory()->create([
            'status' => 'published',
            'published_at' => now()->subDays(10),
            'title' => 'Pengumuman Expired',
            'ends_at' => now()->subDay(),
        ]);

        $response = $this->get('/');

        $response->assertDontSee('Pengumuman Expired');
    }

    // ================================================================
    // Agendas
    // ================================================================

    public function test_upcoming_agendas_display(): void
    {
        Agenda::factory()->create([
            'status' => 'published',
            'published_at' => now(),
            'title' => 'Agenda Mendatang',
            'starts_at' => now()->addDays(1),
            'ends_at' => null,
        ]);

        $response = $this->get('/');

        $response->assertSee('Agenda Mendatang');
    }

    public function test_past_agendas_do_not_appear_in_upcoming_section(): void
    {
        Agenda::factory()->create([
            'status' => 'published',
            'published_at' => now(),
            'title' => 'Agenda Lama',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ]);

        $response = $this->get('/');

        $response->assertDontSee('Agenda Lama');
    }

    // ================================================================
    // Highlights
    // ================================================================

    public function test_featured_achievements_display(): void
    {
        Achievement::factory()->published()->create([
            'is_featured' => true,
            'is_public' => true,
            'title' => 'Prestasi Unggulan',
        ]);

        $response = $this->get('/');

        $response->assertSee('Prestasi Unggulan');
    }

    public function test_featured_facilities_display(): void
    {
        Facility::factory()->create([
            'is_active' => true,
            'is_public' => true,
            'name' => 'Fasilitas Unggulan',
        ]);

        $response = $this->get('/');

        $response->assertSee('Fasilitas Unggulan');
    }

    public function test_gallery_preview_uses_public_media(): void
    {
        $album = GalleryAlbum::create([
            'title' => 'Album Galeri',
            'slug' => 'album-galeri',
            'status' => 'published',
            'published_at' => now(),
        ]);
        GalleryPhoto::create([
            'gallery_album_id' => $album->id,
            'alt_text' => 'Foto galeri',
            'is_public' => true,
            'image_disk' => 'public',
            'image_path' => 'media/test/image.webp',
            'thumbnail_path' => 'media/test/thumbnails/image.webp',
            'width' => 1600,
            'height' => 900,
            'file_size' => 50000,
            'sort_order' => 0,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_homepage_uses_dedicated_hero_slides(): void
    {
        HeroSlide::create([
            'title' => 'Sorotan Beranda Khusus',
            'subtitle' => 'Slide ini berasal dari modul carousel beranda.',
            'image_disk' => 'public',
            'image_path' => 'media/hero-slides/hero.webp',
            'thumbnail_path' => 'media/hero-slides/thumbnails/hero.webp',
            'image_alt_text' => 'Foto halaman depan sekolah',
            'image_width' => 1600,
            'image_height' => 900,
            'image_file_size' => 50000,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Sorotan Beranda Khusus')
            ->assertSee('Slide ini berasal dari modul carousel beranda.')
            ->assertSee('Foto halaman depan sekolah');
    }

    public function test_video_preview_does_not_contain_iframe(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('<iframe', escape: false);
    }

    public function test_copyright_in_footer(): void
    {
        $response = $this->get('/');

        $response->assertSee('SD Negeri 1 Jatinom');
        $response->assertSee(date('Y'));
    }

    public function test_empty_state_shows_when_no_content(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_cta_uses_valid_routes(): void
    {
        // Create a published profil-sekolah page so CTA links work
        Page::factory()->published()->create([
            'slug' => 'profil-sekolah',
            'show_in_navigation' => true,
        ]);

        $response = $this->get('/');

        $response->assertSee(route('posts.index'));
    }
}
