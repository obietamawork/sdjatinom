# Media Service Rules

These rules apply inside `app/Services/Media/`.

- Read `docs/04-media-management.md`.
- Use centralized presets from `config/media.php`.
- Validate MIME, size, and dimensions.
- Auto-orient before resizing.
- Do not upscale smaller images.
- Encode content images to WebP.
- Generate thumbnails.
- Use random or UUID filenames.
- Remove unnecessary metadata.
- Return typed processing results.
- Clean up partial files after failure.
- Delete old files only after new files are safely stored.
- Keep database and file state consistent.
- Never store video files.
- Validate and parse YouTube URLs.
- Reject iframe HTML and arbitrary embed code.
- Do not trust original filenames as final paths.
