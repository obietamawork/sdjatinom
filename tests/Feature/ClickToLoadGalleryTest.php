<?php

namespace Tests\Feature;

use App\Enums\GalleryVideoStatus;
use App\Models\GalleryVideo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClickToLoadGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_html_does_not_contain_iframe(): void
    {
        $video = GalleryVideo::create([
            'title' => 'Test Video',
            'slug' => 'test-video',
            'youtube_id' => 'dQw4w9WgXcQ',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'status' => GalleryVideoStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('video-gallery.show', $video));
        $response->assertOk();

        // No iframes in the HTML
        $response->assertDontSee('<iframe', false);
    }

    public function test_initial_html_does_not_contain_youtube_com_embed(): void
    {
        $video = GalleryVideo::create([
            'title' => 'Test Video',
            'slug' => 'test-video',
            'youtube_id' => 'dQw4w9WgXcQ',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'status' => GalleryVideoStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('video-gallery.show', $video));

        // Ensure no youtube.com/embed on initial load
        $response->assertDontSee('youtube.com/embed', false);
    }

    public function test_initial_html_does_not_contain_youtube_nocookie_embed_iframe(): void
    {
        $video = GalleryVideo::create([
            'title' => 'Test Video',
            'slug' => 'test-video',
            'youtube_id' => 'dQw4w9WgXcQ',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'status' => GalleryVideoStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('video-gallery.show', $video));

        // The privacy URL should NOT appear as an iframe src, but the data attribute may contain it
        // We specifically check that no <iframe> tag contains youtube-nocookie.com
        $response->assertDontSee('<iframe', false);
    }

    public function test_video_id_is_available_in_data_attribute(): void
    {
        $video = GalleryVideo::create([
            'title' => 'Test Video',
            'slug' => 'test-video',
            'youtube_id' => 'dQw4w9WgXcQ',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'status' => GalleryVideoStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('video-gallery.show', $video));
        $response->assertOk();
        $response->assertSee('data-youtube-id="dQw4w9WgXcQ"', false);
    }

    public function test_play_button_is_present(): void
    {
        $video = GalleryVideo::create([
            'title' => 'Test Video',
            'slug' => 'test-video',
            'youtube_id' => 'dQw4w9WgXcQ',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'status' => GalleryVideoStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('video-gallery.show', $video));
        $response->assertOk();
        $response->assertSee('data-play-button', false);
    }

    public function test_fallback_canonical_link_is_present(): void
    {
        $video = GalleryVideo::create([
            'title' => 'Test Video',
            'slug' => 'test-video',
            'youtube_id' => 'dQw4w9WgXcQ',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'status' => GalleryVideoStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('video-gallery.show', $video));
        $response->assertOk();
        $response->assertSee('Buka di YouTube', false);
        $response->assertSee($video->youtube_url, false);
    }

    public function test_description_is_escaped(): void
    {
        $video = GalleryVideo::create([
            'title' => 'Test Video',
            'slug' => 'test-video',
            'youtube_id' => 'dQw4w9WgXcQ',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'description' => '<script>alert("xss")</script>',
            'status' => GalleryVideoStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('video-gallery.show', $video));
        $response->assertOk();
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee('<script>', false);
    }

    public function test_draft_video_does_not_appear(): void
    {
        GalleryVideo::create([
            'title' => 'Draft Video',
            'slug' => 'draft-video',
            'youtube_id' => 'aaaaaaaaaaa',
            'youtube_url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa',
            'status' => GalleryVideoStatus::Draft,
        ]);

        $response = $this->get(route('video-gallery.index'));
        $response->assertDontSee('Draft Video');
    }

    public function test_published_video_appears_on_public_index(): void
    {
        GalleryVideo::create([
            'title' => 'Published Video',
            'slug' => 'published-video',
            'youtube_id' => 'dQw4w9WgXcQ',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'status' => GalleryVideoStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('video-gallery.index'));
        $response->assertSee('Published Video');
    }
}
