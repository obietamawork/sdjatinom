<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Media Storage Disk
    |--------------------------------------------------------------------------
    |
    | The filesystem disk used for public media files.
    | Must be a Laravel filesystem disk configured in config/filesystems.php.
    |
    */

    'disk' => env('MEDIA_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Base Directory
    |--------------------------------------------------------------------------
    |
    | Base directory inside the media disk where all media files are stored.
    | Subdirectories are created automatically based on context.
    |
    */

    'base_directory' => env('MEDIA_BASE_DIRECTORY', 'media'),

    /*
    |--------------------------------------------------------------------------
    | Allowed Image Extensions
    |--------------------------------------------------------------------------
    |
    | Only these file extensions are accepted for image upload.
    |
    */

    'allowed_extensions' => [
        'jpeg',
        'jpg',
        'png',
        'webp',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed MIME Types
    |--------------------------------------------------------------------------
    |
    | Only these MIME types are accepted, verified by file content.
    |
    */

    'allowed_mime_types' => [
        'image/jpeg',
        'image/png',
        'image/webp',
    ],

    /*
    |--------------------------------------------------------------------------
    | Maximum Upload Size
    |--------------------------------------------------------------------------
    |
    | Maximum allowed file size in kilobytes.
    | Default: 10240 KB (10 MB) so ordinary phone photos are accepted;
    | the image is compressed to WebP after upload.
    |
    */

    'max_upload_kb' => env('MEDIA_MAX_UPLOAD_KB', 10240),

    /*
    |--------------------------------------------------------------------------
    | Image Quality
    |--------------------------------------------------------------------------
    |
    | WebP quality for the main optimized image (0–100).
    |
    */

    'webp_quality' => env('MEDIA_WEBP_QUALITY', 82),

    /*
    |--------------------------------------------------------------------------
    | Thumbnail Quality
    |--------------------------------------------------------------------------
    |
    | WebP quality for thumbnails (0–100).
    | Slightly lower than main image to save space.
    |
    */

    'thumbnail_quality' => env('MEDIA_THUMBNAIL_QUALITY', 78),

    /*
    |--------------------------------------------------------------------------
    | Maximum Dimensions
    |--------------------------------------------------------------------------
    |
    | The maximum width and height in pixels for the main image.
    | Images larger than this are resized proportionally without upscaling.
    |
    */

    'max_width' => 2000,
    'max_height' => 2000,

    /*
    |--------------------------------------------------------------------------
    | Maximum Input Dimensions
    |--------------------------------------------------------------------------
    |
    | Guardrails before GD decodes the image into memory. A compressed image can
    | be small in bytes while still having a very large pixel count. Rejecting those
    | early prevents fatal memory errors on shared-hosting-like PHP limits.
    |
    */

    'max_input_width' => (int) env('MEDIA_MAX_INPUT_WIDTH', 10000),
    'max_input_height' => (int) env('MEDIA_MAX_INPUT_HEIGHT', 10000),
    'max_input_pixels' => (int) env('MEDIA_MAX_INPUT_PIXELS', 40000000),

    /*
    |--------------------------------------------------------------------------
    | Minimum Dimensions
    |--------------------------------------------------------------------------
    |
    | The minimum width and height in pixels for uploaded images. Images
    | smaller than this are never rejected — they are scaled up
    | automatically to meet it (see ImageOptimizationService::upscaleToMeetMinimum()).
    |
    */

    'minimum_width' => 640,
    'minimum_height' => 360,

    /*
    |--------------------------------------------------------------------------
    | Thumbnail Dimensions
    |--------------------------------------------------------------------------
    |
    | Default thumbnail size in pixels. Thumbnails are center-cropped.
    |
    */

    'thumbnail_width' => 480,
    'thumbnail_height' => 320,

    /*
    |--------------------------------------------------------------------------
    | Thumbnail Aspect Ratio
    |--------------------------------------------------------------------------
    |
    | The target aspect ratio for thumbnails, expressed as width:height.
    | Used for documentation and guidance display.
    |
    */

    'thumbnail_ratio' => '3:2',

    /*
    |--------------------------------------------------------------------------
    | Thumbnail Profiles
    |--------------------------------------------------------------------------
    |
    | Named profiles that define processing parameters for different
    | image contexts. Each profile can specify main image and thumbnail
    | dimensions, quality, and crop behavior.
    |
    | Only add profiles when they are actually used by a feature.
    |
    */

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
        'gallery' => [
            'minimum_width' => 800,
            'minimum_height' => 600,
            'main' => [
                'max_width' => 1600,
                'max_height' => 1600,
                'quality' => 82,
            ],
            'thumbnail' => [
                'width' => 480,
                'height' => 360,
                'quality' => 78,
                'crop' => 'center',
            ],
        ],
        'content_landscape' => [
            'minimum_width' => 800,
            'minimum_height' => 450,
            'main' => [
                'max_width' => 1600,
                'max_height' => 900,
                'quality' => 82,
            ],
            'thumbnail' => [
                'width' => 480,
                'height' => 270,
                'quality' => 78,
                'crop' => 'center',
            ],
        ],
        'hero' => [
            'minimum_width' => 1280,
            'minimum_height' => 720,
            'main' => [
                'max_width' => 1920,
                'max_height' => 1080,
                'quality' => 82,
            ],
            'thumbnail' => [
                'width' => 480,
                'height' => 270,
                'quality' => 78,
                'crop' => 'center',
            ],
        ],
        'staff_profile' => [
            'minimum_width' => 480,
            'minimum_height' => 600,
            'main' => [
                'max_width' => 800,
                'max_height' => 1000,
                'quality' => 82,
            ],
            'thumbnail' => [
                'width' => 320,
                'height' => 400,
                'quality' => 78,
                'crop' => 'center',
            ],
        ],
        'facility' => [
            'minimum_width' => 800,
            'minimum_height' => 533,
            'main' => [
                'max_width' => 1200,
                'max_height' => 800,
                'quality' => 82,
            ],
            'thumbnail' => [
                'width' => 480,
                'height' => 320,
                'quality' => 78,
                'crop' => 'center',
            ],
        ],
        'achievement' => [
            'minimum_width' => 800,
            'minimum_height' => 600,
            'main' => [
                'max_width' => 1200,
                'max_height' => 900,
                'quality' => 82,
            ],
            'thumbnail' => [
                'width' => 480,
                'height' => 360,
                'quality' => 78,
                'crop' => 'center',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Media Variant Profiles
    |--------------------------------------------------------------------------
    |
    | Named variant profiles for art-directed image rendering.
    | Each variant defines dimensions (max/crop), quality, and target ratio.
    | Variants without a crop setting preserve the original aspect ratio
    | within the max dimensions (fit within).
    |
    | Only generate variants that are actually referenced by layout contexts.
    |
    */

    'variants' => [
        'gallery_main' => [
            'max_width' => 2000,
            'max_height' => 2000,
            'quality' => 82,
            'crop' => null,
        ],
        'hero_desktop' => [
            'max_width' => 1600,
            'max_height' => 900,
            'quality' => 82,
            'crop' => 'center',
        ],
        'hero_tablet' => [
            'max_width' => 1200,
            'max_height' => 750,
            'quality' => 82,
            'crop' => 'center',
        ],
        'hero_mobile' => [
            'max_width' => 768,
            'max_height' => 960,
            'quality' => 80,
            'crop' => 'center',
        ],
        'editorial_feature' => [
            'max_width' => 1200,
            'max_height' => 800,
            'quality' => 82,
            'crop' => 'center',
        ],
        'content_card' => [
            'max_width' => 800,
            'max_height' => 533,
            'quality' => 82,
            'crop' => 'center',
        ],
        'thumbnail' => [
            'max_width' => 480,
            'max_height' => 320,
            'quality' => 78,
            'crop' => 'center',
        ],
        'open_graph' => [
            'max_width' => 1200,
            'max_height' => 630,
            'quality' => 82,
            'crop' => 'center',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Hero Carousel Settings
    |--------------------------------------------------------------------------
    */

    'hero_carousel' => [
        'max_slides' => 5,
        'autoplay_interval_ms' => 6500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Minimum Source Dimensions for Hero Eligibility
    |--------------------------------------------------------------------------
    |
    | Photos smaller than both dimensions are not eligible for hero slides.
    |
    */

    'hero_minimum_width' => 1200,
    'hero_minimum_height' => 675,

    /*
    |--------------------------------------------------------------------------
    | Keep Original
    |--------------------------------------------------------------------------
    |
    | Whether to keep the original uploaded file after the optimized
    | version has been created. Set to true only when there is a
    | documented need for the original.
    |
    */

    'keep_original' => false,

];
