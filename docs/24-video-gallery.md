# Video Gallery — Phase 3B

## Overview

The video gallery stores references to YouTube videos. No video files are uploaded to the server.

- **YouTube URL Parser** — validates and extracts video IDs from YouTube URLs.
- **Video Gallery CMS** — admin CRUD for video metadata.
- **Public click-to-load gallery** — privacy-first embedding.

## YouTube URL Parser

File: `app/Services/Media/YouTubeUrlParser.php`

### Supported URL Formats

| Format | Example |
|---|---|
| Standard watch | `https://www.youtube.com/watch?v=VIDEO_ID` |
| Without www | `https://youtube.com/watch?v=VIDEO_ID` |
| Mobile | `https://m.youtube.com/watch?v=VIDEO_ID` |
| Short link | `https://youtu.be/VIDEO_ID` |
| Embed | `https://www.youtube.com/embed/VIDEO_ID` |
| Shorts | `https://www.youtube.com/shorts/VIDEO_ID` |
| Music | `https://music.youtube.com/watch?v=VIDEO_ID` |

### Rejected Inputs

- Non-YouTube domains (`vimeo.com`, `youtube.com.example.com`).
- Raw iframe HTML.
- Arbitrary HTML.
- JavaScript URLs.
- Playlist URLs without a video ID.
- Channel URLs.
- Empty or whitespace-only input.
- Invalid video ID format (too short/long, invalid characters).

### Output

```php
[
    'video_id'        => 'dQw4w9WgXcQ',
    'canonical_url'   => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    'privacy_embed_url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
]
```

The embed URL uses `youtube-nocookie.com` for privacy. No YouTube API is called.

## Video Model (`GalleryVideo`)

| Column | Type | Notes |
|---|---|---|
| `title` | string | Required |
| `slug` | string | Unique route key |
| `youtube_id` | string | Extracted by parser |
| `youtube_url` | string | Canonical URL from parser |
| `description` | text | Nullable, XSS-escaped |
| `status` | string | `GalleryVideoStatus` enum: `draft` / `published` |
| `published_at` | timestamp | Managed by server |
| `is_featured` | boolean | Display ordering |
| `sort_order` | unsigned int | Secondary ordering |

No video files, thumbnails, or remote API calls.

## Click-to-Load Privacy

### Behavior

- **Initial page load**: No iframes, no requests to YouTube.
- **Placeholder**: A CSS gradient background with a play icon and video title.
- **User click**: JavaScript creates the iframe dynamically.
- **Result**: iframe using `youtube-nocookie.com/embed/{id}` with `loading="lazy"`.
- **Noscript fallback**: A direct link to the YouTube video.

### JavaScript

File: `resources/js/youtube-click-to-load.js`

- Vanilla JS, no external dependencies.
- Bundled through Vite.
- Selects `[data-click-to-load]` containers.
- Creates iframe only on `click` of `[data-play-button]`.
- iframe attributes: `allow="accelerometer; gyroscope; encrypted-media"`, `allowfullscreen`, `loading="lazy"`.
- No autoplay without user interaction.

### Security

- No raw iframe HTML accepted in input.
- No YouTube API requests from the server.
- `youtube-nocookie.com` used instead of `youtube.com`.
- Description escaped with Blade's `e()`.
- Link "Buka di YouTube" available as fallback.

## Public Routes

```
GET /galeri-video                    → video-gallery.index
GET /galeri-video/{galleryVideo:slug} → video-gallery.show
```

- Index shows only published videos, ordered by featured → sort order.
- Detail shows click-to-load player.
- Breadcrumb navigation.

## Admin Routes

```
admin.gallery-videos.index   → GET    /admin/gallery-videos
admin.gallery-videos.create  → GET    /admin/gallery-videos/create
admin.gallery-videos.store   → POST   /admin/gallery-videos
admin.gallery-videos.edit    → GET    /admin/gallery-videos/{galleryVideo}/edit
admin.gallery-videos.update  → PUT    /admin/gallery-videos/{galleryVideo}
admin.gallery-videos.destroy → DELETE /admin/gallery-videos/{galleryVideo}
```

## Testing

```bash
php artisan test --filter=YouTube
php artisan test --filter=GalleryVideo
php artisan test --filter=ClickToLoad
```

### Click-to-Load Test Assertions

- Initial HTML does not contain `<iframe`.
- Initial HTML does not contain `youtube.com/embed`.
- Initial HTML does not contain `youtube-nocookie.com/embed` as an iframe.
- Video ID available in `data-youtube-id` attribute.
- Play button (`data-play-button`) present.
- Fallback canonical link present.
- Description is escaped.
- Draft videos do not appear in public index.
- Published videos appear in public index.