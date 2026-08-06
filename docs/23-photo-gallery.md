# Photo Gallery — Phase 3B

## Overview

The photo gallery consists of:

- **Gallery albums** — containers for curated photo sets.
- **Gallery photos** — individual images processed by the Media Foundation.
- **Public photo gallery** — browseable index and album detail pages.

Each photo is processed through `ImageOptimizationService` (WebP conversion, thumbnail generation, metadata stripping). Albums determine grouping and publication.

## Album Model (`GalleryAlbum`)

| Column | Type | Notes |
|---|---|---|
| `title` | string | Required |
| `slug` | string | Unique route key |
| `description` | text | Nullable |
| `status` | string | `GalleryAlbumStatus` enum: `draft` / `published` |
| `published_at` | timestamp | Managed by server on publish/draft transitions |
| `is_featured` | boolean | Display ordering priority |
| `sort_order` | unsigned int | Secondary ordering |

### Album Scopes and Methods

- `published()` — status=published, published_at not null, published_at ≤ now()
- `publiclyVisible()` — alias for published()
- `ordered()` — is_featured DESC, sort_order ASC, created_at DESC
- `isPubliclyVisible()` — instance method checking same conditions
- `coverPhoto()` — returns cover photo or first public photo as fallback
- `photos()` — HasMany relation to GalleryPhoto

### Deletion Protection

An album with existing photos **cannot be deleted** silently. The controller returns an error prompting the user to delete photos first.

## Photo Model (`GalleryPhoto`)

| Column | Type | Notes |
|---|---|---|
| `gallery_album_id` | FK | Constrained, cascade on delete |
| `title` | string | Nullable |
| `alt_text` | string | Required, validated by `ValidImageAltText` rule |
| `caption` | text | Nullable, XSS-escaped in output |
| `image_disk` | string | Filesystem disk name (e.g. `public`) |
| `image_path` | string | Relative path to main WebP image |
| `thumbnail_path` | string | Relative path to thumbnail WebP |
| `width` | int | Final width after processing |
| `height` | int | Final height after processing |
| `file_size` | int | File size in bytes |
| `is_cover` | boolean | Max one per album |
| `is_public` | boolean | Default true |
| `sort_order` | unsigned int | Display order |

### Image Lifecycle

1. Uploaded file is validated (MIME, extension, size, min dimensions).
2. `ImageOptimizationService` processes the image (auto-orient, resize, WebP encode, thumbnail).
3. Main image and thumbnail are stored in `media/gallery/photos/` and `media/gallery/photos/thumbnails/`.
4. Metadata (width, height, file size, disk, paths) is stored in the database.
5. **No raw original** is kept (config `keep_original = false`).
6. On **update without file**: existing image is preserved.
7. On **replace**: new image is processed first, old files deleted after success.
8. On **failure**: all newly created files are cleaned up.
9. On **delete**: database record removed, main + thumbnail files deleted.

### Cover Selection

- Only one photo can be the cover per album.
- Setting a new cover disables the previous cover within a database transaction.
- When a cover photo is deleted, the first public photo by sort order becomes the fallback.
- Private photos cannot serve as public cover.

### Cross-Album Access Prevention

Photo routes are nested under albums (`admin.gallery-albums.photos.*`). Controllers verify `$galleryPhoto->gallery_album_id === $galleryAlbum->id` and abort 404 on mismatch.

## Public Routes

```
GET /galeri-foto                    → photo-gallery.index
GET /galeri-foto/{galleryAlbum:slug} → photo-gallery.show
```

- Index shows only published albums, ordered by featured → sort order.
- Album detail shows only `is_public = true` photos, paginated (20 per page).
- Thumbnails are used for grid display.
- Clicking a thumbnail opens a Bootstrap modal with the full-size image.
- Alt text is used for `alt` attributes and `aria-label`.
- Caption is escaped with Blade's `e()` helper.

## Admin Routes

```
admin.gallery-albums.index          → GET    /admin/gallery-albums
admin.gallery-albums.create         → GET    /admin/gallery-albums/create
admin.gallery-albums.store          → POST   /admin/gallery-albums
admin.gallery-albums.edit           → GET    /admin/gallery-albums/{galleryAlbum}/edit
admin.gallery-albums.update         → PUT    /admin/gallery-albums/{galleryAlbum}
admin.gallery-albums.destroy        → DELETE /admin/gallery-albums/{galleryAlbum}
admin.gallery-albums.photos.index   → GET    /admin/gallery-albums/{album}/photos
admin.gallery-albums.photos.create  → GET    /admin/gallery-albums/{album}/photos/create
admin.gallery-albums.photos.store   → POST   /admin/gallery-albums/{album}/photos
admin.gallery-albums.photos.edit    → GET    /admin/gallery-albums/{album}/photos/{photo}/edit
admin.gallery-albums.photos.update  → PUT    /admin/gallery-albums/{album}/photos/{photo}
admin.gallery-albums.photos.destroy → DELETE /admin/gallery-albums/{album}/photos/{photo}
```

## Upload Form Guidance

Every photo upload form displays:

- Accepted formats: JPG, JPEG, PNG, atau WebP.
- Ideal dimensions for gallery: 1600×1200 (landscape 4:3), 1200×1600 (portrait 3:4).
- Minimum dimensions: 800×600 piksel.
- Maximum file size: 2 MB.
- Notice that images are converted to WebP.
- Notice that thumbnails are generated.
- Preview before upload.
- Required alt text field.

## Testing

```bash
php artisan test --filter=GalleryAlbum
php artisan test --filter=GalleryPhoto
```
