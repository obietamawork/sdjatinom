# Media Foundation — Phase 3A

## Overview

This document describes the media foundation layer implemented in Phase 3A.
It covers the central configuration, image processing service, reusable upload components,
thumbnail generation, and alt-text validation.

These features are the base for future photo and video gallery CMS modules (Phase 3B).

## Dependencies

- **intervention/image** 3.11.8 (core library)
- **intervention/image-laravel** 1.5.9 (Laravel integration)
- **PHP GD** with JPEG, PNG, and WebP support

No Imagick, Spatie Media Library, Flysystem cloud adapters, or queue workers are required.

## GD Driver

The image driver is configured in `config/image.php`:

```php
'driver' => \Intervention\Image\Drivers\Gd\Driver::class,
'options' => [
    'autoOrientation' => true,
    'strip' => true,
],
```

The `strip` option removes EXIF metadata during encoding.

## Central Media Configuration

File: `config/media.php`

| Key | Default | Environment |
|---|---|---|
| `disk` | `public` | `MEDIA_DISK` |
| `base_directory` | `media` | — |
| `allowed_extensions` | `jpeg, jpg, png, webp` | — |
| `allowed_mime_types` | `image/jpeg, image/png, image/webp` | — |
| `max_upload_kb` | `2048` (2 MB) | `MEDIA_MAX_UPLOAD_KB` |
| `max_input_width` | `5000` | `MEDIA_MAX_INPUT_WIDTH` |
| `max_input_height` | `5000` | `MEDIA_MAX_INPUT_HEIGHT` |
| `max_input_pixels` | `12000000` | `MEDIA_MAX_INPUT_PIXELS` |
| `webp_quality` | `82` | `MEDIA_WEBP_QUALITY` |
| `thumbnail_quality` | `78` | `MEDIA_THUMBNAIL_QUALITY` |
| `max_width` | `2000` | — |
| `max_height` | `2000` | — |
| `minimum_width` | `640` | — |
| `minimum_height` | `360` | — |
| `thumbnail_width` | `480` | — |
| `thumbnail_height` | `320` | — |
| `thumbnail_ratio` | `3:2` | — |
| `keep_original` | `false` | — |

### Profiles

The config supports named processing profiles:

```php
'profiles' => [
    'default' => [
        'main' => [
            'max_width' => 2000,
            'max_height' => 2000,
            'quality' => 82,
        ],
        'thumbnail' => [
            'width' => 480,
            'height' => 320,
            'quality' => 78,
            'crop' => 'center',
        ],
    ],
],
```

Additional profiles can be added when new feature contexts require different dimensions.

## Storage

- Disk: `public` (Laravel filesystem disk, configured in `config/filesystems.php`)
- Base directory: `storage/app/public/media/`
- Public URL: accessible via `/storage/media/...` symlink
- The `php artisan storage:link` command creates the `public_html/storage` symlink

### Directory structure

```
storage/app/public/media/
├── general/
│   ├── thumbnails/
│   └── [random-name].webp
└── gallery/
    └── photos/
        ├── thumbnails/
        └── [random-name].webp
```

Subdirectories are created per context (e.g., `gallery/photos`, `achievements`).

### Separation from downloads

Media files (public images) and download documents (private) are stored on separate disks:
- Media: `public` disk → `storage/app/public/media/`
- Downloads: `downloads` disk → `storage/app/private/downloads/`

## Allowed Input Formats

**Accepted:**
- `image/jpeg` (`.jpg`, `.jpeg`)
- `image/png` (`.png`)
- `image/webp` (`.webp`)

**Rejected:**
- `image/svg+xml` (`.svg`) — vector format, script risk
- `image/gif` (`.gif`) — animation may break in processing
- `image/bmp` (`.bmp`)
- `image/tiff` (`.tiff`, `.tif`)
- `image/heic` (`.heic`)
- `image/avif` (`.avif`)
- `image/x-icon` (`.ico`)
- `text/html`, `application/x-php`, etc.

Validation checks file content (MIME type), not just extension.

## Image Processing Pipeline

File: `app/Services/Media/ImageOptimizationService.php`

1. Validate MIME, extension, file size, and minimum dimensions
2. Read with GD via Intervention Image
3. Auto-orient based on EXIF orientation tag
4. Resize proportionally without upscaling (only if larger than max dimensions)
5. Encode to WebP (strips all metadata)
6. Generate thumbnail with center crop
7. Store both files with random 40-character filenames
8. Return `OptimizedImage` DTO with metadata
9. Clean up partial files on failure

### Auto-orient

The image is rotated according to EXIF orientation metadata before any processing.

### Resize (no upscale)

Images are first checked with a lightweight dimension preflight before GD decodes the full image. This prevents compressed but very large pixel-count images from causing fatal memory errors on shared-hosting-like PHP limits.

Images are resized if they exceed the selected profile's output `max_width` or `max_height`. The aspect ratio is preserved.
Images smaller than the maximum dimensions are kept at their original size.

### WebP Quality

Default quality: 82/100. Controllable via `MEDIA_WEBP_QUALITY` environment variable.

### Metadata Removal

All EXIF metadata is removed through the WebP re-encoding process.
The Intervention Image `strip` option is enabled in `config/image.php`.

## Thumbnail Generation

- Default size: 480×320 px (3:2 ratio)
- Center crop is used
- No upscaling — images smaller than the target are kept as-is
- Quality: 78/100, slightly lower than the main image
- Stored in a `thumbnails/` subdirectory alongside the main image
- Filename matches the main image filename (predictable from metadata)

### Small image behavior

If an image is smaller than the thumbnail dimensions in both width and height,
it is returned without cropping or upscaling.

## Alt-Text Validation

File: `app/Rules/ValidImageAltText.php`

### Rules

- Must be a string
- Must not be empty (after trimming)
- Maximum 160 characters
- Must not be a filename (e.g., `IMG_1024.jpg`)
- Must not be a URL (e.g., `https://example.com/image.jpg`)
- Must not contain HTML tags
- Must not be a generic single word: `gambar`, `foto`, `image`, `photo`, `picture`, `img`, `pic`

### Normalization

The `ValidImageAltText::normalize()` helper:
- Trims whitespace
- Collapses multiple whitespace characters into a single space
- Preserves original Unicode and punctuation
- Returns `null` for empty input

### Messages

All validation messages are in Bahasa Indonesia.

## Blade Upload Component

File: `resources/views/components/admin/image-upload-field.blade.php`

### Props

| Prop | Type | Default |
|---|---|---|
| `name` | string | `image` |
| `label` | string | `Gambar` |
| `required` | bool | `false` |
| `acceptedFormats` | string | From config |
| `idealDimensions` | string | From config |
| `idealRatio` | string | — |
| `minimumDimensions` | string | From config |
| `maximumSize` | string | From config |
| `thumbnailNotice` | bool | `true` |
| `conversionNotice` | bool | `true` |
| `existingImageUrl` | string|null | `null` |
| `helpText` | string|null | `null` |

### Features

- Visible label with required marker
- File input with `accept` attribute for allowed formats
- Guidance section showing formats, ideal dimensions, ratio, minimum, max size, WebP conversion, and thumbnail info
- Error display near the field (uses `$errors`)
- New image preview (powered by JavaScript)
- Existing image preview when editing
- Clear button to remove selected file
- Accessible: labels, `aria-describedby`, `aria-invalid`, `aria-live` region
- Responsive layout using Bootstrap 5

## Preview JavaScript

File: `resources/js/image-upload-preview.js`

- Vanilla JavaScript (no framework dependency)
- Uses `URL.createObjectURL()` for local preview
- Revokes old object URLs to prevent memory leaks
- Supports multiple upload fields on the same page
- Validates file type on the client side
- Errors do not block form submission
- No external requests made
- No files uploaded before form submission

Imported via `resources/js/app.js` and bundled with Vite.

## Cleanup Lifecycle

### On processing failure

If the image processing pipeline fails at any point:
- All newly created files (main and thumbnail) are deleted
- An `ImageProcessingException` is thrown
- Error is logged (without sensitive data)

### On delete

- Deletes both the main image and its thumbnail

### On replace

- New image is processed and stored first
- Old files are only deleted after new files are confirmed stored
- If the old file deletion fails, it is logged but the replacement is considered successful

### File paths

File paths are derived from the stored metadata, never from user input.

## Shared Hosting Compatibility

- The `public` disk uses a Laravel symlink (`public_html/storage` → `storage/app/public`)
- No Node.js runtime needed on production
- No queue workers needed
- No Redis required
- All processing happens synchronously during the HTTP request

## Running Tests

```bash
# Media-specific tests
php artisan test --filter=Media

# All tests
php artisan test

# Code style
./vendor/bin/pint --test

# Frontend build
npm run build
```

## Files Created

### New files

| File | Purpose |
|---|---|
| `config/media.php` | Central media configuration |
| `config/image.php` | Intervention Image configuration |
| `app/Exceptions/ImageProcessingException.php` | Domain exception for image errors |
| `app/Services/Media/OptimizedImage.php` | DTO for processed image metadata |
| `app/Services/Media/ImageOptimizationService.php` | Main image processing service |
| `app/Rules/ValidImageAltText.php` | Alt-text validation rule |
| `resources/views/components/admin/image-upload-field.blade.php` | Reusable upload component |
| `resources/js/image-upload-preview.js` | Client-side preview script |
| `tests/Fixtures/ImageFixture.php` | Test image generators |
| `tests/Feature/Media/MediaConfigurationTest.php` | Config tests |
| `tests/Feature/Media/ImageOptimizationServiceTest.php` | Service tests |
| `tests/Feature/Media/ImageUploadFieldComponentTest.php` | Component tests |
| `tests/Feature/Media/ValidImageAltTextTest.php` | Alt-text tests |

### Modified files

| File | Change |
|---|---|
| `composer.json` | Added `intervention/image` and `intervention/image-laravel` |
| `resources/js/app.js` | Added import for `image-upload-preview.js` |
| `.env.example` | Added `MEDIA_*` environment variables |

## Features Not Yet Available

- Gallery albums
- Photo gallery CMS
- Public photo gallery
- YouTube URL parser
- Video gallery CMS
- Public click-to-load video gallery
- AI-generated alt text
