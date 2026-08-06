<?php

namespace Tests\Feature\Media;

use App\Exceptions\ImageProcessingException;
use App\Services\Media\YouTubeUrlParser;
use Tests\TestCase;

class YouTubeUrlParserTest extends TestCase
{
    private YouTubeUrlParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new YouTubeUrlParser;
    }

    private function assertValidParse(string $url, string $expectedId): void
    {
        $result = $this->parser->parse($url);
        $this->assertEquals($expectedId, $result['video_id']);
        $this->assertEquals("https://www.youtube.com/watch?v={$expectedId}", $result['canonical_url']);
        $this->assertEquals("https://www.youtube-nocookie.com/embed/{$expectedId}", $result['privacy_embed_url']);
    }

    private function assertInvalid(string $url): void
    {
        $this->expectException(ImageProcessingException::class);
        $this->parser->parse($url);
    }

    public function test_parses_standard_watch_url(): void
    {
        $this->assertValidParse('https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ');
    }

    public function test_parses_watch_url_without_www(): void
    {
        $this->assertValidParse('https://youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ');
    }

    public function test_parses_mobile_watch_url(): void
    {
        $this->assertValidParse('https://m.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ');
    }

    public function test_parses_short_youtu_be_url(): void
    {
        $this->assertValidParse('https://youtu.be/dQw4w9WgXcQ', 'dQw4w9WgXcQ');
    }

    public function test_parses_embed_url(): void
    {
        $this->assertValidParse('https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ');
    }

    public function test_parses_shorts_url(): void
    {
        $this->assertValidParse('https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ');
    }

    public function test_parses_url_with_additional_query_params(): void
    {
        $this->assertValidParse(
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=120s&list=PL123',
            'dQw4w9WgXcQ'
        );
    }

    public function test_rejects_fake_domain(): void
    {
        $this->assertInvalid('https://youtube.com.example.com/watch?v=dQw4w9WgXcQ');
    }

    public function test_rejects_raw_iframe(): void
    {
        $this->assertInvalid('<iframe width="560" height="315" src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>');
    }

    public function test_rejects_html(): void
    {
        $this->assertInvalid('<div>not a video</div>');
    }

    public function test_rejects_javascript_url(): void
    {
        $this->assertInvalid('javascript:alert("xss")');
    }

    public function test_rejects_invalid_video_id(): void
    {
        $this->assertInvalid('https://youtu.be/ab');
    }

    public function test_rejects_empty_input(): void
    {
        $this->assertInvalid('');
    }

    public function test_rejects_whitespace_only(): void
    {
        $this->assertInvalid('   ');
    }

    public function test_rejects_playlist_url_without_video_id(): void
    {
        $this->assertInvalid('https://www.youtube.com/playlist?list=PL1234567890');
    }

    public function test_rejects_channel_url(): void
    {
        $this->assertInvalid('https://www.youtube.com/channel/UC1234567890');
    }

    public function test_rejects_non_youtube_host(): void
    {
        $this->assertInvalid('https://vimeo.com/123456789');
    }

    public function test_canonical_url_is_correct(): void
    {
        $result = $this->parser->parse('https://youtu.be/dQw4w9WgXcQ');
        $this->assertEquals('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $result['canonical_url']);
    }

    public function test_privacy_embed_url_is_correct(): void
    {
        $result = $this->parser->parse('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
        $this->assertEquals('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $result['privacy_embed_url']);
    }

    public function test_parses_music_youtube_url(): void
    {
        $this->assertValidParse('https://music.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ');
    }

    public function test_parses_url_with_hyphen_and_underscore_in_id(): void
    {
        $this->assertValidParse('https://www.youtube.com/watch?v=a-b_c1X2Y3Z', 'a-b_c1X2Y3Z');
    }
}
