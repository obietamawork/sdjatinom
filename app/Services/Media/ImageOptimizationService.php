<?php

namespace App\Services\Media;

use App\Exceptions\ImageProcessingException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Exceptions\RuntimeException;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Throwable;

class ImageOptimizationService
{
    private ImageManager $manager;

    private array $config;

    private array $profile;

    public function __construct(?string $profile = null)
    {
        $this->manager = new ImageManager(new Driver);
        $this->config = Config::get('media');
        $this->profile = $this->config['profiles'][$profile ?? 'default'] ?? $this->config['profiles']['default'];
    }

    /**
     * Process an uploaded image: validate, optimize, convert to WebP, and generate thumbnail.
     *
     * @param  UploadedFile  $file  The uploaded file.
     * @param  string  $subdirectory  Context subdirectory inside the base media directory, e.g. 'gallery/photos'.
     *
     * @throws ImageProcessingException
     */
    public function process(UploadedFile $file, string $subdirectory = 'general'): OptimizedImage
    {
        $this->validateFile($file);
        $this->ensureDecodeMemory();

        $disk = $this->config['disk'];
        $baseDir = $this->config['base_directory'];
        $mainDir = $baseDir.'/'.$subdirectory;
        $thumbDir = $baseDir.'/'.$subdirectory.'/thumbnails';

        $randomName = Str::random(40).'.webp';
        $mainPath = $mainDir.'/'.$randomName;
        $thumbPath = $thumbDir.'/'.$randomName;

        $tempMainPath = null;
        $tempThumbPath = null;

        try {
            // Read original file — used for main image
            $image = $this->manager->read($file->getRealPath());

            // Auto-orient based on EXIF metadata
            $image->orient();

            // Resize main image: upscale first if smaller than the profile minimum
            // (never reject a small photo — adjust it instead), then cap to maximum.
            $image = $this->upscaleToMeetMinimum($image);
            $mainImage = $this->resizeToFit($image, $this->profile['main']['max_width'], $this->profile['main']['max_height']);

            // Encode to WebP (strips metadata via re-encode)
            $mainQuality = $this->profile['main']['quality'] ?? $this->config['webp_quality'];
            $encodedMain = $mainImage->encode(new WebpEncoder($mainQuality));
            $mainSize = strlen($encodedMain->toString());
            $finalWidth = $mainImage->width();
            $finalHeight = $mainImage->height();

            // Store main image
            Storage::disk($disk)->put($mainPath, $encodedMain->toString());
            $tempMainPath = $mainPath;
            unset($image, $mainImage, $encodedMain);

            // Re-read file for thumbnail generation to avoid mutation
            $thumbSource = $this->manager->read($file->getRealPath());
            $thumbSource->orient();

            // Generate thumbnail
            $thumbnail = $this->generateThumbnail($thumbSource);
            $thumbQuality = $this->profile['thumbnail']['quality'] ?? $this->config['thumbnail_quality'];
            $encodedThumb = $thumbnail->encode(new WebpEncoder($thumbQuality));
            $thumbSize = strlen($encodedThumb->toString());

            // Store thumbnail
            Storage::disk($disk)->put($thumbPath, $encodedThumb->toString());
            $tempThumbPath = $thumbPath;

            $thumbWidth = $thumbnail->width();
            $thumbHeight = $thumbnail->height();

            // Clean up original if configured
            if (! ($this->config['keep_original'] ?? false)) {
                // The original file is temporary (UploadedFile) and will be cleaned up by PHP
            }

            return new OptimizedImage(
                disk: $disk,
                path: $mainPath,
                filename: $randomName,
                mimeType: 'image/webp',
                extension: 'webp',
                width: $finalWidth,
                height: $finalHeight,
                fileSize: $mainSize,
                thumbnailPath: $thumbPath,
                thumbnailFilename: $randomName,
                thumbnailWidth: $thumbWidth,
                thumbnailHeight: $thumbHeight,
                thumbnailFileSize: $thumbSize,
            );
        } catch (ImageProcessingException $e) {
            $this->cleanupOnFailure($disk, [$tempMainPath, $tempThumbPath]);
            throw $e;
        } catch (RuntimeException $e) {
            $this->cleanupOnFailure($disk, [$tempMainPath, $tempThumbPath]);
            Log::warning('Image processing failed (runtime): '.$e->getMessage());
            throw new ImageProcessingException('Gagal memproses gambar. Format gambar tidak didukung atau file rusak.', 0, $e);
        } catch (Throwable $e) {
            $this->cleanupOnFailure($disk, [$tempMainPath, $tempThumbPath]);
            Log::error('Image processing failed: '.$e->getMessage());
            throw new ImageProcessingException('Gagal memproses gambar.', 0, $e);
        }
    }

    /**
     * Delete the main image and its thumbnail variant.
     */
    public function delete(string $path): void
    {
        $disk = $this->config['disk'];

        // Delete thumbnail
        $thumbPath = $this->thumbnailPathFor($path);
        if (Storage::disk($disk)->exists($thumbPath)) {
            Storage::disk($disk)->delete($thumbPath);
        }

        // Delete main image
        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    /**
     * Delete only the thumbnail variant for a given main image path.
     */
    public function deleteVariants(string $path): void
    {
        $disk = $this->config['disk'];
        $thumbPath = $this->thumbnailPathFor($path);

        if (Storage::disk($disk)->exists($thumbPath)) {
            Storage::disk($disk)->delete($thumbPath);
        }
    }

    /**
     * Replace an existing image with a new upload.
     * The old files are only deleted after the new files are stored successfully.
     *
     * @param  string  $oldPath  The path of the existing main image.
     * @param  UploadedFile  $newFile  The new uploaded file.
     * @param  string  $subdirectory  Context subdirectory.
     *
     * @throws ImageProcessingException
     */
    public function replace(string $oldPath, UploadedFile $newFile, string $subdirectory = 'general'): OptimizedImage
    {
        $disk = $this->config['disk'];

        // Process new file first (stores new files)
        $result = $this->process($newFile, $subdirectory);

        try {
            // Only delete old files after new files are safely stored
            $this->delete($oldPath);
        } catch (Throwable $e) {
            // Log but don't fail — the new files are already stored
            Log::warning('Failed to delete old image files during replacement: '.$e->getMessage());
        }

        return $result;
    }

    /**
     * Validate the uploaded file.
     *
     * @throws ImageProcessingException
     */
    private function validateFile(UploadedFile $file): void
    {
        $allowedExts = $this->config['allowed_extensions'];
        $allowedMimes = $this->config['allowed_mime_types'];
        $maxKb = $this->config['max_upload_kb'];

        // Check extension
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $allowedExts, true)) {
            throw new ImageProcessingException(
                'Format file tidak didukung. Gunakan: '.implode(', ', $allowedExts).'.'
            );
        }

        // Check MIME type via file content
        $mime = $file->getMimeType();
        if (! in_array($mime, $allowedMimes, true)) {
            throw new ImageProcessingException(
                'Jenis file tidak valid. Unggah file gambar yang valid (JPG, PNG, atau WebP).'
            );
        }

        // Check file size
        $sizeKb = $file->getSize() / 1024;
        if ($sizeKb > $maxKb) {
            $maxMb = round($maxKb / 1024, 1);
            throw new ImageProcessingException(
                "Ukuran file terlalu besar. Maksimum {$maxMb} MB."
            );
        }

        // Verify it's actually an image by trying to read dimensions
        $realMime = $file->getMimeType();
        if (! str_starts_with($realMime, 'image/')) {
            throw new ImageProcessingException('File yang diunggah bukan gambar yang valid.');
        }

        $this->validateInputDimensions($file);
    }

    /**
     * Best-effort raise of the memory limit so large phone photos can be decoded.
     * Hosts that forbid ini_set simply keep their own limit.
     */
    private function ensureDecodeMemory(): void
    {
        $target = 512 * 1024 * 1024;
        $current = $this->memoryLimitBytes();

        if ($current !== -1 && $current < $target) {
            @ini_set('memory_limit', '512M');
        }
    }

    private function memoryLimitBytes(): int
    {
        $raw = trim((string) ini_get('memory_limit'));

        if ($raw === '' || $raw === '-1') {
            return -1;
        }

        $value = (int) $raw;

        return match (strtolower(substr($raw, -1))) {
            'g' => $value * 1024 ** 3,
            'm' => $value * 1024 ** 2,
            'k' => $value * 1024,
            default => $value,
        };
    }

    /**
     * Validate dimensions before GD decodes the full image into memory.
     *
     * @throws ImageProcessingException
     */
    private function validateInputDimensions(UploadedFile $file): void
    {
        $size = @getimagesize($file->getRealPath());

        if ($size === false) {
            throw new ImageProcessingException('File gambar tidak dapat dibaca. Periksa file dan unggah kembali.');
        }

        [$width, $height] = $size;
        $maxWidth = (int) ($this->config['max_input_width'] ?? 5000);
        $maxHeight = (int) ($this->config['max_input_height'] ?? 5000);
        $maxPixels = (int) ($this->config['max_input_pixels'] ?? 12000000);
        $pixels = $width * $height;

        if ($width > $maxWidth || $height > $maxHeight || $pixels > $maxPixels) {
            $maxMegapixels = round($maxPixels / 1000000, 1);

            throw new ImageProcessingException(
                "Dimensi gambar terlalu besar untuk diproses. Maksimum {$maxWidth}x{$maxHeight} piksel atau {$maxMegapixels} megapiksel. Perkecil gambar lalu unggah kembali."
            );
        }
    }

    /**
     * Upscale an image that is smaller than the profile's minimum dimensions,
     * so a small photo is adjusted to fit rather than rejected outright.
     * No-op when no minimum is configured or the image already meets it.
     */
    private function upscaleToMeetMinimum(ImageInterface $image): ImageInterface
    {
        $minW = $this->profile['minimum_width'] ?? $this->config['minimum_width'] ?? null;
        $minH = $this->profile['minimum_height'] ?? $this->config['minimum_height'] ?? null;

        if (! $minW || ! $minH) {
            return $image;
        }

        $width = $image->width();
        $height = $image->height();

        if ($width >= $minW && $height >= $minH) {
            return $image;
        }

        $ratio = max($minW / $width, $minH / $height);

        $newWidth = (int) round($width * $ratio);
        $newHeight = (int) round($height * $ratio);

        return $image->scale(width: $newWidth, height: $newHeight);
    }

    /**
     * Resize an image to fit within the given dimensions while maintaining aspect ratio.
     * Only downscales — upscaling (when needed) already happened in upscaleToMeetMinimum().
     */
    private function resizeToFit(ImageInterface $image, int $maxWidth, int $maxHeight): ImageInterface
    {
        $width = $image->width();
        $height = $image->height();

        // Only resize if larger than maximum
        if ($width <= $maxWidth && $height <= $maxHeight) {
            return $image;
        }

        $ratio = min($maxWidth / $width, $maxHeight / $height);
        $ratio = min($ratio, 1.0);

        $newWidth = (int) round($width * $ratio);
        $newHeight = (int) round($height * $ratio);

        return $image->scale(width: $newWidth, height: $newHeight);
    }

    /**
     * Generate a thumbnail with center crop, scaling up first if the source
     * is smaller than the thumbnail so every image gets a properly filled,
     * correctly cropped thumbnail instead of a small leftover original.
     */
    private function generateThumbnail(ImageInterface $image): ImageInterface
    {
        $thumbWidth = $this->profile['thumbnail']['width'] ?? $this->config['thumbnail_width'];
        $thumbHeight = $this->profile['thumbnail']['height'] ?? $this->config['thumbnail_height'];

        // Cover: scale (up or down) to cover the thumbnail area, then center crop
        return $image->cover($thumbWidth, $thumbHeight, 'center');
    }

    /**
     * Derive the thumbnail path from the main image path.
     * Converts 'media/gallery/photos/abc.webp' to 'media/gallery/photos/thumbnails/abc.webp'.
     */
    private function thumbnailPathFor(string $mainPath): string
    {
        $pathInfo = pathinfo($mainPath);
        $dir = $pathInfo['dirname'];
        $filename = $pathInfo['basename'];

        return $dir.'/thumbnails/'.$filename;
    }

    /**
     * Clean up partially created files on failure.
     */
    private function cleanupOnFailure(string $disk, array $paths): void
    {
        foreach ($paths as $path) {
            if ($path !== null && Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }
    }

    // ──────────────────────────────────────────
    // Media Variant Generation
    // ──────────────────────────────────────────

    /**
     * Generate all media variants for a given photo file.
     *
     * @param  string  $sourcePath  Path to the main (full-size) image file.
     * @param  string  $filename  The random filename (e.g. "abc.webp").
     * @param  string  $subdirectory  Base subdirectory (e.g. "gallery/photos").
     * @return array<string, string> Map of variant name → stored path.
     *
     * @throws ImageProcessingException
     */
    public function generateVariants(string $sourcePath, string $filename, string $subdirectory = 'gallery/photos'): array
    {
        $disk = $this->config['disk'];
        $baseDir = $this->config['base_directory'];
        $variantsConfig = $this->config['variants'] ?? [];
        $generated = [];

        if (! Storage::disk($disk)->exists($sourcePath)) {
            throw new ImageProcessingException('Source image not found for variant generation.');
        }

        try {
            $sourceImage = $this->manager->read(Storage::disk($disk)->path($sourcePath));
            $sourceWidth = $sourceImage->width();
            $sourceHeight = $sourceImage->height();

            foreach ($variantsConfig as $variantName => $variantConfig) {
                $variantDir = $baseDir.'/'.$subdirectory.'/variants/'.str_replace('_', '-', $variantName);
                $variantPath = $variantDir.'/'.$filename;

                // Skip if source too small for hero variants (no upscale)
                if (in_array($variantName, ['hero_desktop', 'hero_tablet', 'hero_mobile'])) {
                    $heroMinW = $this->config['hero_minimum_width'] ?? 1200;
                    $heroMinH = $this->config['hero_minimum_height'] ?? 675;
                    if ($sourceWidth < $heroMinW || $sourceHeight < $heroMinH) {
                        continue;
                    }
                }

                // Skip if source already fits within variant without upscaling — but only skip
                // hero variants where we need specific composition
                $variantMaxW = $variantConfig['max_width'];
                $variantMaxH = $variantConfig['max_height'];

                // Check if upscaling would be needed
                $scaleX = $variantMaxW / $sourceWidth;
                $scaleY = $variantMaxH / $sourceHeight;
                $scale = min($scaleX, $scaleY, 1.0);

                if ($scale >= 1.0 && $sourceWidth <= $variantMaxW && $sourceHeight <= $variantMaxH) {
                    // Source is already within variant bounds — just copy
                    Storage::disk($disk)->put($variantPath, Storage::disk($disk)->get($sourcePath));
                    $generated[$variantName] = $variantPath;

                    continue;
                }

                // Crop behavior
                $variantImage = clone $sourceImage;

                if (($variantConfig['crop'] ?? null) === 'center') {
                    $variantImage = $variantImage->cover($variantMaxW, $variantMaxH, 'center');
                } else {
                    $variantImage = $this->resizeToFit($variantImage, $variantMaxW, $variantMaxH);
                }

                $quality = $variantConfig['quality'] ?? 82;
                $encoded = $variantImage->encode(new WebpEncoder($quality));

                Storage::disk($disk)->put($variantPath, $encoded->toString());
                $generated[$variantName] = $variantPath;
            }

            return $generated;
        } catch (Throwable $e) {
            // Clean up any partial variant files
            foreach ($generated as $gPath) {
                if (Storage::disk($disk)->exists($gPath)) {
                    Storage::disk($disk)->delete($gPath);
                }
            }
            Log::error('Variant generation failed: '.$e->getMessage());
            throw new ImageProcessingException('Gagal menghasilkan varian gambar.', 0, $e);
        }
    }

    /**
     * Delete all variants for a given main image path.
     */
    public function deleteAllVariants(string $sourcePath, string $subdirectory = 'gallery/photos'): void
    {
        $disk = $this->config['disk'];
        $variantsConfig = $this->config['variants'] ?? [];
        $pathInfo = pathinfo($sourcePath);
        $filename = $pathInfo['basename'];

        foreach ($variantsConfig as $variantName => $variantConfig) {
            $variantDir = dirname($sourcePath).'/variants/'.str_replace('_', '-', $variantName);
            $variantPath = $variantDir.'/'.$filename;

            if (Storage::disk($disk)->exists($variantPath)) {
                Storage::disk($disk)->delete($variantPath);
            }
        }
    }

    /**
     * Check if a source image is eligible for hero variants.
     */
    public function isHeroEligible(int $width, int $height): bool
    {
        $minW = $this->config['hero_minimum_width'] ?? 1200;
        $minH = $this->config['hero_minimum_height'] ?? 675;

        return $width >= $minW && $height >= $minH;
    }
}
