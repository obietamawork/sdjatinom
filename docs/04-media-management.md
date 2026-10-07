# Media Management

> **Status:** Phase 3 (Photo Gallery, Video Gallery, and YouTube integration) is complete.
> See [22-media-foundation.md](22-media-foundation.md) for the media foundation implementation.
> See [23-photo-gallery.md](23-photo-gallery.md) for the photo gallery implementation.
> See [24-video-gallery.md](24-video-gallery.md) for the video gallery implementation.

## Media Types

The gallery has two media types:

1. Photos uploaded to the CMS.
2. Videos referenced from YouTube.

They may share albums, but they have separate tables, validation, and processing.

Homepage carousel images are managed separately from gallery photos. Carousel images are curated highlights for the public homepage, use the Hero preset, and are not automatically pulled from gallery albums.

## Image Upload Guidance

Every image input must display guidance before file selection.

Required guidance:

- Accepted formats.
- Ideal dimensions.
- Ideal ratio.
- Minimum dimensions when applicable.
- Maximum size.
- Maximum safe input dimensions.
- WebP conversion notice.
- Compression notice.
- Thumbnail or crop notice.
- Preview.

Use a reusable Blade component so wording and values come from `config/media.php`.

Example:

```text
Format: JPG, JPEG, PNG, atau WebP.
Dimensi ideal: 1200 × 675 piksel, rasio 16:9.
Ukuran maksimum: 2 MB.
Dimensi input maksimum: 5000 x 5000 piksel atau 12 megapiksel.
Gambar akan dioptimalkan, diperkecil sesuai preset, dikompresi, dan dikonversi otomatis ke WebP.
Bagian tepi dapat terpotong pada thumbnail.
```

## Recommended Presets

| Use | Ideal | Ratio | Minimum | Max input |
|---|---:|---:|---:|---:|
| Hero | 1920×1080 | 16:9 | 1280×720 | 2 MB |
| Post thumbnail | 1200×675 | 16:9 | 800×450 | 2 MB |
| Teacher photo | 800×1000 | 4:5 | 480×600 | 2 MB |
| Facility | 1200×800 | 3:2 | 800×533 | 2 MB |
| Achievement | 1200×900 | 4:3 | 800×600 | 2 MB |
| Gallery landscape | 1600×1200 | 4:3 | 800×600 | 2 MB |
| Gallery portrait | 1200×1600 | 3:4 | 600×800 | 2 MB |
| Logo | 1000×1000 | 1:1 | 400×400 | 2 MB |

## Image Processing

Use Intervention Image 3 with the GD driver.

Pipeline:

```text
Validate MIME and size
-> Read dimensions with lightweight preflight
-> Reject unsafe pixel dimensions before GD decode
-> Auto-orient
-> Upscale proportionally if smaller than the profile minimum
-> Resize proportionally (downscale) if larger than the profile maximum
-> Remove unnecessary metadata
-> Encode WebP
-> Generate thumbnail (cover crop, upscales small sources to fill the frame)
-> Store files
-> Store database record
```

Default WebP quality: 82.

Rules:

- Input: JPG, JPEG, PNG, or WebP.
- Reject SVG, GIF animation, HEIC, TIFF, BMP, and fake MIME files.
- Random or UUID filenames.
- No binary image data in the database.
- The database record must not survive a failed file operation.
- Replacing an image deletes the old files only after the new files are safely stored.
- Deleting a record removes main and thumbnail files.
- Informative images require alt text.
- Never reject an upload for being too small — upscale it to the profile minimum instead.
- Thumbnail crop is allowed; main-image distortion is not.

## Suggested Photo Fields

```text
gallery_images
- id
- gallery_album_id nullable
- title
- image_path
- thumbnail_path
- alt_text
- caption nullable
- event_date nullable
- display_order
- is_published
- published_at nullable
- timestamps
- soft deletes when approved
```

## YouTube Video Gallery

The admin uploads video to YouTube first.

CMS stores:

- Title.
- YouTube URL.
- Canonical video ID.
- Optional description.
- Optional event date.
- Publication settings.

Supported URL forms:

- `youtube.com/watch?v=...`
- `youtu.be/...`
- `youtube.com/shorts/...`
- `youtube.com/embed/...`

Reject:

- Uploaded video files.
- Raw iframe HTML.
- Script.
- Arbitrary embed code.
- Non-YouTube hosts.

Generate embeds internally from the validated video ID.

## Video Performance

Use click-to-load:

1. Show thumbnail.
2. Show title and play button.
3. Create the iframe only after user action.
4. Do not autoplay with sound.
5. Preserve aspect ratio.
6. Use lazy loading.

A YouTube API key is not required for the initial implementation.

## Suggested Video Fields

```text
gallery_videos
- id
- gallery_album_id nullable
- title
- youtube_url
- youtube_video_id
- description nullable
- event_date nullable
- display_order
- is_published
- published_at nullable
- timestamps
- soft deletes when approved
```
