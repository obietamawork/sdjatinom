# Deployment

## Local Development

Docker is local-only.

Default services:

- PHP and Apache.
- MySQL or MariaDB.

Optional profile:

- Node for Vite.

Apache document root:

```text
/var/www/html/public_html
```

Xdebug is disabled by default.

GD must support JPEG, PNG, and WebP.

## Recommended Repository Layout

```text
project-root/
├── app/
├── bootstrap/
├── config/
├── database/
├── docker/
├── public_html/
├── resources/
├── routes/
├── storage/
├── tests/
├── vendor/
├── artisan
├── compose.yaml
├── Dockerfile
├── composer.json
├── package.json
└── vite.config.js
```

## Shared Hosting Layout

```text
/home/account/
├── app/
├── bootstrap/
├── config/
├── database/
├── public_html/
├── resources/
├── routes/
├── storage/
├── vendor/
├── artisan
└── .env
```

Only `public_html/` is publicly served.

## Public and Private Storage

Preferred public storage:

```text
storage/app/public
-> public_html/storage symlink
```

If symlinks are unavailable (shared hosting), use the `media` disk:

```env
MEDIA_DISK=media
MEDIA_ROOT=/home/username/public_html/media
MEDIA_URL=https://example.com/media
```

The `media` disk is configured in `config/filesystems.php` and defaults to `storage/app/public` for development. When `MEDIA_ROOT` is set to a path inside `public_html/`, media files are served directly without symlinks.

Only optimized public media files should go into this directory. Laravel source files, `.env`, raw uploads, and download documents remain outside `public_html/`.

Private files remain under:

```text
storage/app/private
```

Never place PPDB documents or sensitive complaint attachments in public storage.

Downloads disk (`storage/app/private/downloads`) is also private. No symlink is needed. Files are delivered through the Laravel controller.

## Upload Configuration

The application has its own upload limits in `config/downloads.php` (default 10 MB). Ensure PHP and shared hosting `upload_max_filesize` and `post_max_size` are set accordingly.

For Downloads, the maximum file size is configured via `DOWNLOAD_MAX_KB` environment variable (default: 10240 KB).

## Site Settings

Site Settings store school identity and contact info. They are stored in the database. Secrets (APP_KEY, database passwords, API keys) must remain in `.env` only. Site Settings do not support dynamic logo or favicon uploads. The verified school logo is deployed as a public static asset.

## Build

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan optimize:clear
php artisan migrate --force
php artisan optimize
```

Initialize only the verified identity baseline and missing core page drafts:

```bash
php artisan school:initialize-baseline
```

The command is idempotent and does not overwrite existing site-setting values or
existing pages. Core pages remain drafts until their factual school content has
been reviewed by the administrator.

Admin tidak dibuat oleh seeder. Buat atau perbarui akun secara eksplisit dengan
`php artisan admin:create`; command menolak kata sandi umum/bawaan. Jangan
menjalankan `migrate:fresh` pada database berisi data, dan jangan memakai
`docker compose down -v` kecuali memang ingin menghapus volume database.

Suite test memaksa `APP_ENV=testing`, `DB_CONNECTION=sqlite`, dan database
`:memory:` melalui `phpunit.xml`; dengan begitu `RefreshDatabase` tidak dapat
menghapus database development atau production.

## Production Environment

Pastikan `expose_php=Off` aktif melalui `.user.ini` atau panel konfigurasi PHP
hosting. Jalankan `php artisan deployment:audit --production` dan periksa bahwa
respons publik tidak mengirim header `X-Powered-By`.

Required checks:

- `APP_ENV=production`.
- `APP_DEBUG=false`.
- Correct `APP_URL`.
- HTTPS.
- Valid `APP_KEY`.
- Correct database credentials.
- Writable `storage`.
- Writable `bootstrap/cache`.
- `public_html` web root.
- Vite assets present.
- OpenRouter key configured if AI is enabled.
- WebP supported.
- No Xdebug.
- No Node runtime.
- No Docker requirement.
- No development dependencies.

Copy `.env.production.example` to the server as `.env`, replace every placeholder,
then generate a real application key. Do not upload the template with live secrets.

### Resend email

Email is sent through Laravel's SMTP transport, so no additional SDK or permanent
queue worker is required. Use the Resend SMTP settings:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.resend.com
MAIL_PORT=587
MAIL_USERNAME=resend
MAIL_PASSWORD=YOUR_RESEND_API_KEY
MAIL_TIMEOUT=10
MAIL_FROM_ADDRESS=website@YOUR_VERIFIED_DOMAIN
MAIL_FROM_NAME="SD Negeri 1 Jatinom"
```

The Resend account must have an API key and verified sending domain. Keep
`QUEUE_CONNECTION=sync` for shared hosting. Every email includes a deterministic
Resend idempotency header to reduce accidental duplicate delivery.

### Automated audit

Run after configuring the server and building assets:

```bash
php artisan deployment:audit --production
composer audit
npm audit --omit=dev
```

The production audit returns a failing exit code for missing HTTPS, production
environment, APP_KEY, Resend settings, private storage, database connectivity,
WebP support, build assets, or required AI configuration. Running the command
without `--production` keeps production-only gaps as warnings for local work.

## Manual Smoke Tests

- Homepage.
- Admin login and logout.
- CMS create/edit.
- Image upload and WebP output.
- Photo gallery.
- YouTube video preview and playback.
- PPDB form.
- Private PPDB document access.
- PPDB print.
- Complaint form.
- AI feature and fallback.
- Mobile navigation.
- Error pages.
- Direct access attempts to private paths.
- Rate limiting.

Runbook backup, restore, rollback, retensi, dan respons insiden tersedia di
`docs/38-production-operations.md`.
