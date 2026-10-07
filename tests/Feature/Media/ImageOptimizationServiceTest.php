<?php

namespace Tests\Feature\Media;

use App\Exceptions\ImageProcessingException;
use App\Services\Media\ImageOptimizationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\ImageFixture;
use Tests\TestCase;

class ImageOptimizationServiceTest extends TestCase
{
    private ImageOptimizationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->service = new ImageOptimizationService;
    }

    // ================================================================
    // Valid Input Processing
    // ================================================================

    public function test_valid_jpeg_can_be_processed(): void
    {
        $file = ImageFixture::jpeg();

        $result = $this->service->process($file);

        $this->assertNotNull($result);
        $this->assertEquals('image/webp', $result->mimeType);
        Storage::disk('public')->assertExists($result->path);
    }

    public function test_valid_png_can_be_processed(): void
    {
        $file = ImageFixture::png();

        $result = $this->service->process($file);

        $this->assertNotNull($result);
        $this->assertEquals('image/webp', $result->mimeType);
        Storage::disk('public')->assertExists($result->path);
    }

    public function test_valid_webp_can_be_processed(): void
    {
        $file = ImageFixture::webp();

        $result = $this->service->process($file);

        $this->assertNotNull($result);
        $this->assertEquals('image/webp', $result->mimeType);
        Storage::disk('public')->assertExists($result->path);
    }

    public function test_twelve_megapixel_phone_photo_over_old_two_mb_limit_is_accepted(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'phone_').'.jpg';
        $image = imagecreatetruecolor(4032, 3024);
        for ($y = 0; $y < 3024; $y += 6) {
            for ($x = 0; $x < 4032; $x += 6) {
                imagefilledrectangle($image, $x, $y, $x + 5, $y + 5, imagecolorallocate($image, ($x + $y) % 256, mt_rand(0, 255), mt_rand(0, 255)));
            }
        }
        imagejpeg($image, $path, 85);
        imagedestroy($image);

        $this->assertGreaterThan(2 * 1024 * 1024, filesize($path));

        $file = new UploadedFile($path, 'IMG_0001.jpg', 'image/jpeg', null, true);
        $result = $this->service->process($file);

        $this->assertEquals('image/webp', $result->mimeType);
        Storage::disk('public')->assertExists($result->path);

        @unlink($path);
    }

    // ================================================================
    // Invalid Input Rejection
    // ================================================================

    public function test_svg_is_rejected(): void
    {
        $this->expectException(ImageProcessingException::class);

        $file = ImageFixture::svg();
        $this->service->process($file);
    }

    public function test_gif_is_rejected(): void
    {
        $this->expectException(ImageProcessingException::class);

        $file = ImageFixture::gif();
        $this->service->process($file);
    }

    public function test_fake_jpg_file_is_rejected(): void
    {
        $this->expectException(ImageProcessingException::class);

        $file = ImageFixture::fakeJpg();
        $this->service->process($file);
    }

    // ================================================================
    // Output Format
    // ================================================================

    public function test_output_is_always_webp(): void
    {
        $jpeg = $this->service->process(ImageFixture::jpeg());
        $this->assertEquals('image/webp', $jpeg->mimeType);
        $this->assertStringEndsWith('.webp', $jpeg->filename);

        $png = $this->service->process(ImageFixture::png());
        $this->assertEquals('image/webp', $png->mimeType);
        $this->assertStringEndsWith('.webp', $png->filename);

        $webp = $this->service->process(ImageFixture::webp());
        $this->assertEquals('image/webp', $webp->mimeType);
        $this->assertStringEndsWith('.webp', $webp->filename);
    }

    public function test_output_filename_is_random(): void
    {
        $result1 = $this->service->process(ImageFixture::jpeg());
        $result2 = $this->service->process(ImageFixture::jpeg());

        $this->assertNotEquals($result1->filename, $result2->filename);
        $this->assertEquals(45, strlen($result1->filename)); // 40 random chars + .webp = 45
    }

    public function test_filename_does_not_contain_original_name(): void
    {
        $result = $this->service->process(ImageFixture::jpeg());

        $this->assertStringNotContainsString('test', $result->filename);
        $this->assertStringNotContainsString('jpg', $result->filename);
    }

    // ================================================================
    // Metadata
    // ================================================================

    public function test_result_metadata_is_correct(): void
    {
        $result = $this->service->process(ImageFixture::jpeg(800, 600));

        $this->assertEquals('public', $result->disk);
        $this->assertStringStartsWith('media/', $result->path);
        $this->assertEquals('image/webp', $result->mimeType);
        $this->assertEquals('webp', $result->extension);
        $this->assertIsInt($result->width);
        $this->assertIsInt($result->height);
        $this->assertIsInt($result->fileSize);
        $this->assertGreaterThan(0, $result->fileSize);
    }

    // ================================================================
    // Main Image Storage
    // ================================================================

    public function test_main_image_is_stored(): void
    {
        $result = $this->service->process(ImageFixture::jpeg());

        Storage::disk('public')->assertExists($result->path);
        $this->assertStringStartsWith('media/', $result->path);
    }

    // ================================================================
    // Thumbnail Storage
    // ================================================================

    public function test_thumbnail_is_stored(): void
    {
        $result = $this->service->process(ImageFixture::jpeg());

        $this->assertNotNull($result->thumbnailPath);
        Storage::disk('public')->assertExists($result->thumbnailPath);
        $this->assertStringContainsString('/thumbnails/', $result->thumbnailPath);
    }

    public function test_thumbnail_has_correct_dimensions(): void
    {
        $result = $this->service->process(ImageFixture::jpeg(1920, 1080));

        $this->assertNotNull($result->thumbnailWidth);
        $this->assertNotNull($result->thumbnailHeight);

        // Thumbnail should be at or below configured size
        $thumbWidth = Config::get('media.thumbnail_width');
        $thumbHeight = Config::get('media.thumbnail_height');

        $this->assertLessThanOrEqual($thumbWidth, $result->thumbnailWidth);
        $this->assertLessThanOrEqual($thumbHeight, $result->thumbnailHeight);
    }

    // ================================================================
    // Resizing
    // ================================================================

    public function test_width_exceeding_max_is_resized(): void
    {
        $maxW = Config::get('media.max_width');
        $result = $this->service->process(ImageFixture::jpeg($maxW + 1, 800));

        // 2001×800 → fit within 2000×2000
        // ratio = min(2000/2001, 2000/800) = 2000/2001 ≈ 0.9995
        // width = 2000, height = round(800 × 2000/2001) = 800
        $this->assertSame(2000, $result->width);
        $this->assertSame(800, $result->height);
        $this->assertSame('image/webp', $result->mimeType);
        Storage::disk('public')->assertExists($result->path);
    }

    public function test_height_exceeding_max_is_resized(): void
    {
        $maxH = Config::get('media.max_height');
        $result = $this->service->process(ImageFixture::jpeg(800, $maxH + 1));

        // 800×2001 → fit within 2000×2000
        // ratio = min(2000/800, 2000/2001) = 2000/2001 ≈ 0.9995
        // height = 2000, width = round(800 × 2000/2001) = 800
        $this->assertSame(2000, $result->height);
        $this->assertSame(800, $result->width);
        $this->assertSame('image/webp', $result->mimeType);
        Storage::disk('public')->assertExists($result->path);
    }

    public function test_image_at_maximum_width_is_preserved(): void
    {
        $result = $this->service->process(ImageFixture::jpeg(2000, 800));

        // At exactly max width, no resize: 2000×800
        $this->assertSame(2000, $result->width);
        $this->assertSame(800, $result->height);
        $this->assertSame('image/webp', $result->mimeType);
        Storage::disk('public')->assertExists($result->path);
    }

    public function test_image_at_maximum_height_is_preserved(): void
    {
        $result = $this->service->process(ImageFixture::jpeg(800, 2000));

        // At exactly max height, no resize: 800×2000
        $this->assertSame(800, $result->width);
        $this->assertSame(2000, $result->height);
        $this->assertSame('image/webp', $result->mimeType);
        Storage::disk('public')->assertExists($result->path);
    }

    public function test_main_image_aspect_ratio_is_preserved(): void
    {
        $result = $this->service->process(ImageFixture::jpeg(1600, 900));

        // 1600:900 = 16:9
        $ratio = round($result->width / $result->height, 4);
        $expected = round(16 / 9, 4);

        // The image is under max dimensions, so it should keep original ratio
        $this->assertEquals($expected, $ratio, 'Aspect ratio should be preserved.', 0.02);

        // Also verify it didn't get upscaled
        $this->assertLessThanOrEqual(1600, $result->width);
        $this->assertLessThanOrEqual(900, $result->height);
    }

    public function test_no_upscaling_for_small_images(): void
    {
        // Use image above minimum dimensions but below max, so no resize occurs
        $result = $this->service->process(ImageFixture::jpeg(700, 500));

        $this->assertEquals(700, $result->width);
        $this->assertEquals(500, $result->height);
    }

    // ================================================================
    // File Size
    // ================================================================

    public function test_file_size_is_available(): void
    {
        $result = $this->service->process(ImageFixture::jpeg());

        $this->assertIsInt($result->fileSize);
        $this->assertGreaterThan(0, $result->fileSize);
    }

    // ================================================================
    // Delete
    // ================================================================

    public function test_delete_removes_main_image(): void
    {
        $result = $this->service->process(ImageFixture::jpeg());

        $this->service->delete($result->path);

        Storage::disk('public')->assertMissing($result->path);
    }

    public function test_delete_removes_thumbnail(): void
    {
        $result = $this->service->process(ImageFixture::jpeg());

        $this->service->delete($result->path);

        Storage::disk('public')->assertMissing($result->thumbnailPath);
    }

    // ================================================================
    // Cleanup on Failure
    // ================================================================

    public function test_failure_cleans_up_partial_files(): void
    {
        $this->expectException(ImageProcessingException::class);

        // SVG should be rejected and no files should remain
        $file = ImageFixture::svg();

        try {
            $this->service->process($file);
        } catch (ImageProcessingException $e) {
            // Verify no partial files exist in media directory
            $files = Storage::disk('public')->allFiles('media');
            $this->assertEmpty($files, 'No files should remain after failed processing.');

            throw $e;
        }
    }

    // ================================================================
    // Replace
    // ================================================================

    public function test_replacement_preserves_old_file_until_new_file_is_stored(): void
    {
        $oldResult = $this->service->process(ImageFixture::jpeg());
        $oldPath = $oldResult->path;

        // Old file should exist before replacement
        Storage::disk('public')->assertExists($oldPath);

        $newResult = $this->service->replace($oldPath, ImageFixture::png());

        // Old file should be gone
        Storage::disk('public')->assertMissing($oldPath);

        // New file should exist
        Storage::disk('public')->assertExists($newResult->path);
    }

    // ================================================================
    // Path Safety
    // ================================================================

    public function test_path_does_not_contain_original_filename(): void
    {
        $result = $this->service->process(ImageFixture::jpeg());

        $this->assertStringNotContainsString('test', $result->path);
        $this->assertStringNotContainsString('jpg', $result->path);
    }

    // ================================================================
    // Storage Fake
    // ================================================================

    public function test_storage_fake_works(): void
    {
        Storage::fake('public');

        $result = $this->service->process(ImageFixture::jpeg());

        Storage::disk('public')->assertExists($result->path);
        $this->assertNotNull($result->thumbnailPath);
        Storage::disk('public')->assertExists($result->thumbnailPath);
    }

    // ================================================================
    // EXIF Orientation
    // ================================================================

    public function test_exif_orientation_6_is_auto_corrected(): void
    {
        $file = ImageFixture::exifOriented6();

        $result = $this->service->process($file);

        // The fixture is 800×640 in its raw orientation, but has EXIF orientation 6
        // (rotate 90° CW). After auto-orientation, the output should be 640×800.
        $this->assertNotNull($result);
        $this->assertEquals(640, $result->width, 'Width should be 640 after 90° CW rotation');
        $this->assertEquals(800, $result->height, 'Height should be 800 after 90° CW rotation');
        $this->assertEquals('image/webp', $result->mimeType, 'Output should be WebP');
        Storage::disk('public')->assertExists($result->path);
    }

    public function test_exif_orientation_thumbnail_has_correct_dimensions(): void
    {
        $file = ImageFixture::exifOriented6();

        $result = $this->service->process($file);

        // After orientation correction, the image is 640×800.
        // The thumbnail should be derived from the oriented image.
        $this->assertNotNull($result->thumbnailPath);
        Storage::disk('public')->assertExists($result->thumbnailPath);
        $this->assertNotNull($result->thumbnailWidth);
        $this->assertNotNull($result->thumbnailHeight);
        $this->assertGreaterThan(0, $result->thumbnailWidth);
        $this->assertGreaterThan(0, $result->thumbnailHeight);
    }

    public function test_exif_orientation_metadata_is_stripped(): void
    {
        // Process the EXIF-oriented image
        $file = ImageFixture::exifOriented6();
        $result = $this->service->process($file);

        // Read the output WebP file and verify it has no EXIF orientation
        $outputPath = Storage::disk('public')->path($result->path);
        $outputContent = file_get_contents($outputPath);

        // WebP RIFF header should not contain EXIF chunks
        // Search for the EXIF orientation marker in the binary
        $orientationTag = pack('v', 0x0112);
        $this->assertFalse(
            strpos($outputContent, $orientationTag) !== false,
            'EXIF orientation tag should not be present in WebP output'
        );

        // Also verify the output is a valid WebP
        $this->assertStringStartsWith('RIFF', $outputContent, 'Output should be a valid WebP (RIFF header)');
    }

    public function test_exif_orientation_no_orphan_files(): void
    {
        $file = ImageFixture::exifOriented6();

        $result = $this->service->process($file);

        // Both files should exist
        Storage::disk('public')->assertExists($result->path);
        Storage::disk('public')->assertExists($result->thumbnailPath);

        // No extra files in the media directory
        $files = Storage::disk('public')->allFiles('media');
        $expectedFiles = [$result->path, $result->thumbnailPath];
        sort($files);
        sort($expectedFiles);
        $this->assertEquals($expectedFiles, $files, 'No orphan files should remain');
    }

    // ================================================================
    // Minimum Dimensions
    // ================================================================

    public function test_image_below_minimum_dimensions_is_upscaled_not_rejected(): void
    {
        $minW = Config::get('media.minimum_width');
        $minH = Config::get('media.minimum_height');

        // A tiny 100×100 image must never be rejected — it should be scaled up
        // to meet the configured minimum instead.
        $result = $this->service->process(ImageFixture::jpeg(100, 100));

        $this->assertNotNull($result);
        $this->assertGreaterThanOrEqual($minW, $result->width);
        $this->assertGreaterThanOrEqual($minH, $result->height);
        Storage::disk('public')->assertExists($result->path);
    }

    public function test_upscaled_image_preserves_aspect_ratio(): void
    {
        // 100×50 is 2:1. Upscaling to meet the minimum must keep that ratio.
        $result = $this->service->process(ImageFixture::jpeg(100, 50));

        $ratio = round($result->width / $result->height, 2);
        $this->assertEquals(2.0, $ratio);
    }

    public function test_image_meeting_minimum_is_not_altered_by_upscaling(): void
    {
        $minW = Config::get('media.minimum_width');
        $minH = Config::get('media.minimum_height');

        $result = $this->service->process(ImageFixture::jpeg($minW, $minH));

        $this->assertEquals($minW, $result->width);
        $this->assertEquals($minH, $result->height);
    }

    public function test_image_exceeding_safe_input_dimensions_is_rejected_before_processing(): void
    {
        Config::set('media.max_input_width', 700);
        Config::set('media.max_input_height', 700);
        Config::set('media.max_input_pixels', 490000);

        $this->expectException(ImageProcessingException::class);

        (new ImageOptimizationService)->process(ImageFixture::jpeg(800, 600));
    }

    // ================================================================
    // Subdirectory
    // ================================================================

    public function test_image_stored_in_correct_subdirectory(): void
    {
        $result = $this->service->process(ImageFixture::jpeg(), 'gallery/photos');

        $this->assertStringStartsWith('media/gallery/photos/', $result->path);
        $this->assertStringStartsWith('media/gallery/photos/thumbnails/', $result->thumbnailPath);
    }
}
