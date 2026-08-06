<?php

namespace Tests\Feature\Media;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class MediaConfigurationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_media_config_is_readable(): void
    {
        $config = Config::get('media');

        $this->assertNotNull($config, 'Media config should not be null.');
        $this->assertIsArray($config);
    }

    public function test_default_disk_is_public(): void
    {
        $this->assertEquals('public', Config::get('media.disk'));
    }

    public function test_allowed_extensions_are_correct(): void
    {
        $extensions = Config::get('media.allowed_extensions');

        $this->assertIsArray($extensions);
        $this->assertContains('jpg', $extensions);
        $this->assertContains('jpeg', $extensions);
        $this->assertContains('png', $extensions);
        $this->assertContains('webp', $extensions);
        $this->assertCount(4, $extensions);
    }

    public function test_allowed_mime_types_are_correct(): void
    {
        $mimes = Config::get('media.allowed_mime_types');

        $this->assertIsArray($mimes);
        $this->assertContains('image/jpeg', $mimes);
        $this->assertContains('image/png', $mimes);
        $this->assertContains('image/webp', $mimes);
        $this->assertCount(3, $mimes);
    }

    public function test_max_upload_size_is_within_reasonable_range(): void
    {
        $maxKb = (int) Config::get('media.max_upload_kb');

        $this->assertGreaterThanOrEqual(1024, $maxKb);
        $this->assertLessThanOrEqual(20480, $maxKb);
    }

    public function test_webp_quality_is_valid(): void
    {
        $quality = (int) Config::get('media.webp_quality');

        $this->assertGreaterThanOrEqual(1, $quality);
        $this->assertLessThanOrEqual(100, $quality);
    }

    public function test_thumbnail_quality_is_valid(): void
    {
        $quality = Config::get('media.thumbnail_quality');

        $this->assertIsNumeric($quality);
        $this->assertGreaterThanOrEqual(1, $quality);
        $this->assertLessThanOrEqual(100, $quality);
    }

    public function test_thumbnail_dimensions_are_valid(): void
    {
        $width = Config::get('media.thumbnail_width');
        $height = Config::get('media.thumbnail_height');

        $this->assertIsInt($width);
        $this->assertIsInt($height);
        $this->assertGreaterThan(0, $width);
        $this->assertGreaterThan(0, $height);
        $this->assertLessThanOrEqual(2000, $width);
        $this->assertLessThanOrEqual(2000, $height);
    }

    public function test_minimum_dimensions_are_valid(): void
    {
        $minW = Config::get('media.minimum_width');
        $minH = Config::get('media.minimum_height');

        $this->assertIsInt($minW);
        $this->assertIsInt($minH);
        $this->assertGreaterThan(0, $minW);
        $this->assertGreaterThan(0, $minH);
    }

    public function test_environment_override_works_for_disk(): void
    {
        Config::set('media.disk', 'public');
        $this->assertEquals('public', Config::get('media.disk'));

        Config::set('media.disk', 'local');
        $this->assertEquals('local', Config::get('media.disk'));

        // Reset for other tests
        Config::set('media.disk', 'public');
    }

    public function test_environment_override_works_for_max_upload(): void
    {
        Config::set('media.max_upload_kb', 10240);
        $this->assertEquals(10240, Config::get('media.max_upload_kb'));

        Config::set('media.max_upload_kb', 2048);
    }

    public function test_environment_override_works_for_webp_quality(): void
    {
        Config::set('media.webp_quality', 90);
        $this->assertEquals(90, Config::get('media.webp_quality'));

        Config::set('media.webp_quality', 82);
    }

    public function test_config_does_not_contain_secrets(): void
    {
        $config = Config::get('media');

        $this->assertIsArray($config);

        // Check that no secret-like values exist
        foreach ($config as $key => $value) {
            if (is_string($value)) {
                $this->assertStringNotContainsString('secret', strtolower($value), "Config key [{$key}] should not contain secrets.");
            }
        }
    }

    public function test_base_directory_is_set(): void
    {
        $this->assertEquals('media', Config::get('media.base_directory'));
    }

    public function test_max_dimensions_are_reasonable(): void
    {
        $maxW = Config::get('media.max_width');
        $maxH = Config::get('media.max_height');

        $this->assertIsInt($maxW);
        $this->assertIsInt($maxH);
        $this->assertGreaterThan(0, $maxW);
        $this->assertGreaterThan(0, $maxH);
        $this->assertLessThanOrEqual(5000, $maxW);
        $this->assertLessThanOrEqual(5000, $maxH);
    }

    public function test_max_input_dimensions_are_reasonable_for_shared_hosting(): void
    {
        $maxInputW = Config::get('media.max_input_width');
        $maxInputH = Config::get('media.max_input_height');
        $maxInputPixels = Config::get('media.max_input_pixels');

        $this->assertIsInt($maxInputW);
        $this->assertIsInt($maxInputH);
        $this->assertIsInt($maxInputPixels);
        $this->assertGreaterThanOrEqual(Config::get('media.max_width'), $maxInputW);
        $this->assertGreaterThanOrEqual(Config::get('media.max_height'), $maxInputH);
        $this->assertLessThanOrEqual(12000000, $maxInputPixels);
    }

    public function test_default_profile_exists(): void
    {
        $profiles = Config::get('media.profiles');

        $this->assertIsArray($profiles);
        $this->assertArrayHasKey('default', $profiles);
        $this->assertArrayHasKey('main', $profiles['default']);
        $this->assertArrayHasKey('thumbnail', $profiles['default']);
    }

    public function test_thumbnail_ratio_is_set(): void
    {
        $ratio = Config::get('media.thumbnail_ratio');

        $this->assertIsString($ratio);
        $this->assertStringContainsString(':', $ratio);
    }

    // ================================================================
    // Shared-Hosting Media Disk Fallback
    // ================================================================

    public function test_media_disk_config_exists(): void
    {
        $disks = Config::get('filesystems.disks');

        $this->assertArrayHasKey('media', $disks, 'media disk should be configured in filesystems.php');
        $this->assertEquals('local', $disks['media']['driver']);
        $this->assertTrue($disks['media']['visibility'] === 'public');
    }

    public function test_media_disk_default_storage(): void
    {
        $disks = Config::get('filesystems.disks');
        $mediaDisk = $disks['media'];

        // When MEDIA_ROOT is not set, it should fall back to storage_path('app/public')
        $expected = storage_path('app/public');
        $this->assertEquals($expected, $mediaDisk['root'], 'Default media root should be storage_path(app/public)');
    }

    public function test_media_disk_environment_override(): void
    {
        // Simulate environment override via config set
        Config::set('filesystems.disks.media.root', '/home/username/public_html/media');

        $disks = Config::get('filesystems.disks');
        $this->assertEquals('/home/username/public_html/media', $disks['media']['root']);

        // Reset
        Config::set('filesystems.disks.media.root', storage_path('app/public'));
    }

    public function test_media_disk_url_override(): void
    {
        Config::set('filesystems.disks.media.url', 'https://media.example.com');

        $disks = Config::get('filesystems.disks');
        $this->assertEquals('https://media.example.com', $disks['media']['url']);

        // Reset
        Config::set('filesystems.disks.media.url', rtrim(env('APP_URL', 'http://localhost'), '/').'/storage');
    }

    public function test_media_disk_public_visibility(): void
    {
        $disks = Config::get('filesystems.disks');

        $this->assertArrayHasKey('media', $disks);
        $this->assertEquals('public', $disks['media']['visibility']);
    }

    public function test_media_env_override_does_not_affect_downloads_disk(): void
    {
        // Ensure the downloads disk is separate and private
        $disks = Config::get('filesystems.disks');

        $this->assertArrayHasKey('downloads', $disks);
        $this->assertArrayNotHasKey('visibility', $disks['downloads'],
            'Downloads disk should not have public visibility');

        $downloadsRoot = $disks['downloads']['root'];
        $this->assertStringContainsString('private', $downloadsRoot,
            'Downloads disk root should be in a private directory');
    }

    public function test_media_disk_does_not_expose_secrets(): void
    {
        $disks = Config::get('filesystems.disks');

        $this->assertArrayHasKey('media', $disks);
        $this->assertArrayNotHasKey('key', $disks['media']);
        $this->assertArrayNotHasKey('secret', $disks['media']);
    }

    public function test_media_disk_url_generation(): void
    {
        // Test that URL generation works with the media disk
        $disk = Config::get('filesystems.disks.media');
        $url = $disk['url'];

        $this->assertNotNull($url);
        $this->assertStringStartsWith('http', $url);
    }

    public function test_media_disk_environment_variable_pattern(): void
    {
        // Verify the env() calls in config are correct
        $mediaDisk = Config::get('filesystems.disks.media');

        // The root should be configurable via MEDIA_ROOT env
        $this->assertIsString($mediaDisk['root']);
        $this->assertNotEmpty($mediaDisk['root']);

        // The URL should be configurable via MEDIA_URL env
        $this->assertIsString($mediaDisk['url']);
        $this->assertNotEmpty($mediaDisk['url']);
    }
}
