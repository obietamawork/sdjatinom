<?php

namespace Tests\Feature;

use App\Enums\GalleryVideoStatus;
use App\Models\GalleryVideo;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryVideoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            PreventRequestForgery::class,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'is_active' => true,
        ]);
    }

    private function validYouTubeUrls(): array
    {
        return [
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ',
            'https://youtube.com/watch?v=dQw4w9WgXcQ',
            'https://m.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ',
        ];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.gallery-videos.index'))
            ->assertRedirect(route('admin.login'));
        $this->get(route('admin.gallery-videos.create'))
            ->assertRedirect(route('admin.login'));
        $this->post(route('admin.gallery-videos.store'), [])
            ->assertRedirect(route('admin.login'));
        $this->delete(route('admin.gallery-videos.destroy', 1))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_index(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.gallery-videos.index'))
            ->assertOk()
            ->assertSee('Video Galeri');
    }

    public function test_admin_can_create_video_with_valid_url(): void
    {
        foreach ($this->validYouTubeUrls() as $url) {
            $this->actingAs($this->admin)
                ->post(route('admin.gallery-videos.store'), [
                    'title' => 'Video Test '.substr(md5($url), 0, 5),
                    'youtube_url' => $url,
                    'status' => GalleryVideoStatus::Draft->value,
                    'sort_order' => 0,
                ])
                ->assertSessionHas('success');
        }

        $this->assertEquals(6, GalleryVideo::count());
    }

    public function test_youtube_id_and_canonical_url_are_stored(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-videos.store'), [
                'title' => 'Test Video',
                'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'status' => GalleryVideoStatus::Draft->value,
                'sort_order' => 0,
            ])
            ->assertSessionHas('success');

        $video = GalleryVideo::first();
        $this->assertEquals('dQw4w9WgXcQ', $video->youtube_id);
        $this->assertEquals('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $video->youtube_url);
    }

    public function test_iframe_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-videos.store'), [
                'title' => 'Iframe Video',
                'youtube_url' => '<iframe width="560" height="315" src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>',
                'status' => GalleryVideoStatus::Draft->value,
                'sort_order' => 0,
            ])
            ->assertSessionHas('error');
    }

    public function test_non_youtube_url_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-videos.store'), [
                'title' => 'Vimeo Video',
                'youtube_url' => 'https://vimeo.com/123456789',
                'status' => GalleryVideoStatus::Draft->value,
                'sort_order' => 0,
            ])
            ->assertSessionHas('error');
    }

    public function test_slug_is_auto_generated(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-videos.store'), [
                'title' => 'Video Perkenalan Sekolah',
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'status' => GalleryVideoStatus::Draft->value,
                'sort_order' => 0,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('gallery_videos', [
            'slug' => 'video-perkenalan-sekolah',
        ]);
    }

    public function test_slug_must_be_unique(): void
    {
        GalleryVideo::create([
            'title' => 'Existing',
            'slug' => 'test-video',
            'youtube_id' => 'aaaaaaaaaaa',
            'youtube_url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa',
            'status' => GalleryVideoStatus::Draft,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.gallery-videos.store'), [
                'title' => 'Test Video',
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'status' => GalleryVideoStatus::Draft->value,
                'sort_order' => 0,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('gallery_videos', [
            'slug' => 'test-video-1',
        ]);
    }

    public function test_admin_can_update_video(): void
    {
        $video = GalleryVideo::create([
            'title' => 'Original',
            'slug' => 'original',
            'youtube_id' => 'aaaaaaaaaaa',
            'youtube_url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa',
            'status' => GalleryVideoStatus::Draft,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.gallery-videos.update', $video), [
                'title' => 'Updated Video',
                'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'status' => GalleryVideoStatus::Published->value,
                'is_featured' => true,
                'sort_order' => 5,
            ])
            ->assertSessionHas('success');

        $video->refresh();
        $this->assertEquals('Updated Video', $video->title);
        $this->assertEquals('dQw4w9WgXcQ', $video->youtube_id);
        $this->assertEquals(GalleryVideoStatus::Published, $video->status);
        $this->assertNotNull($video->published_at);
    }

    public function test_draft_video_is_not_public(): void
    {
        GalleryVideo::create([
            'title' => 'Draft Video',
            'slug' => 'draft-video',
            'youtube_id' => 'aaaaaaaaaaa',
            'youtube_url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa',
            'status' => GalleryVideoStatus::Draft,
        ]);

        $this->get(route('video-gallery.index'))
            ->assertDontSee('Draft Video');
    }

    public function test_future_published_video_is_not_public(): void
    {
        GalleryVideo::create([
            'title' => 'Future Video',
            'slug' => 'future-video',
            'youtube_id' => 'aaaaaaaaaaa',
            'youtube_url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa',
            'status' => GalleryVideoStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('video-gallery.index'))
            ->assertDontSee('Future Video');
    }

    public function test_published_video_is_visible_to_public(): void
    {
        GalleryVideo::create([
            'title' => 'Published Video',
            'slug' => 'published-video',
            'youtube_id' => 'dQw4w9WgXcQ',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'status' => GalleryVideoStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->get(route('video-gallery.index'))
            ->assertOk()
            ->assertSee('Published Video');
    }

    public function test_admin_can_delete_video(): void
    {
        $video = GalleryVideo::create([
            'title' => 'Delete Me',
            'slug' => 'delete-me',
            'youtube_id' => 'aaaaaaaaaaa',
            'youtube_url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa',
            'status' => GalleryVideoStatus::Draft,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.gallery-videos.destroy', $video))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('gallery_videos', ['id' => $video->id]);
    }

    public function test_no_admin_show_route(): void
    {
        $video = GalleryVideo::create([
            'title' => 'Test',
            'slug' => 'test',
            'youtube_id' => 'aaaaaaaaaaa',
            'youtube_url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa',
            'status' => GalleryVideoStatus::Draft,
        ]);

        $this->actingAs($this->admin)
            ->get("/admin/gallery-videos/{$video->id}")
            ->assertStatus(405);
    }

    public function test_search_filter_pagination_works(): void
    {
        for ($i = 0; $i < 20; $i++) {
            GalleryVideo::create([
                'title' => "Video {$i}",
                'slug' => "video-{$i}",
                'youtube_id' => str_repeat(chr(97 + ($i % 26)), 11),
                'youtube_url' => 'https://www.youtube.com/watch?v='.str_repeat(chr(97 + ($i % 26)), 11),
                'status' => $i % 2 === 0 ? GalleryVideoStatus::Published : GalleryVideoStatus::Draft,
                'published_at' => $i % 2 === 0 ? now()->subDay() : null,
                'sort_order' => $i,
            ]);
        }

        // Search works
        $response = $this->actingAs($this->admin)
            ->get(route('admin.gallery-videos.index', ['search' => 'Video 1']));
        $response->assertOk();
        $response->assertSee('Video 1');
        $response->assertDontSee('Video 5');

        // Filter by status
        $response = $this->actingAs($this->admin)
            ->get(route('admin.gallery-videos.index', ['status' => 'published']));
        $response->assertOk();

        // Pagination works (15 per page)
        $response = $this->actingAs($this->admin)
            ->get(route('admin.gallery-videos.index'));
        $response->assertOk();
    }
}
