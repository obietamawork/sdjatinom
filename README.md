# SD Negeri 1 Jatinom

Situs resmi SD Negeri 1 Jatinom — website sekolah, CMS, PPDB, manajemen pengaduan, galeri media, dan asisten AI.

## Persyaratan Sistem

- PHP 8.3+
- Composer
- Node.js 22+
- Docker & Docker Compose (untuk pengembangan lokal)
- MySQL atau MariaDB

## Instalasi Lokal (Docker)

```bash
# 1. Build dan jalankan container
docker compose up -d app database

# 2. Install dependencies PHP
docker compose exec app composer install

# 3. Buat .env dan generate key
docker compose exec app cp .env.example .env
docker compose exec app php artisan key:generate

# 4. Jalankan migrasi (seeder tidak membuat akun default)
docker compose exec app php artisan migrate --seed

# 5. Install frontend dependencies dan build
docker compose --profile frontend run --rm node npm ci
docker compose --profile frontend run --rm node npm run build

# 6. Buat akun admin
docker compose exec app php artisan admin:create
```

Akses: http://localhost:8080

## Membuat Akun Admin

Gunakan Artisan command:

```bash
docker compose exec app php artisan admin:create
```

Anda akan diminta memasukkan nama, email, dan password.

Login admin: http://localhost:8080/admin/login

> **Catatan:** Tidak ada registrasi publik. Hanya admin yang dapat masuk.
> Seeder tidak pernah membuat akun admin atau password bawaan. Jalankan `admin:create` secara eksplisit.
> Jangan menjalankan `migrate:fresh` atau `docker compose down -v` pada data yang ingin dipertahankan karena keduanya dapat menghapus database.

Test otomatis dipaksa memakai SQLite in-memory melalui `phpunit.xml`, sehingga
`RefreshDatabase` tidak pernah menyentuh MariaDB development.

## Perintah Penting

```bash
# Format kode
./vendor/bin/pint --test

# Jalankan test
php artisan test

# Test tertentu
php artisan test --filter=PublicTeachersTest
php artisan test --filter=PublicFacilitiesTest
php artisan test --filter=PublicAchievementsTest
php artisan test --filter=PublicDownloadsTest
php artisan test --filter=ContactTest

# Build frontend
npm run build

# Lihat route
php artisan route:list
```

## Dokumentasi Terkait

| Dokumen | Isi |
|---|---|
| `docs/28-public-directories.md` | Teachers, Facilities, Achievements, Downloads public pages |
| `docs/29-public-contact.md` | Contact page using Site Settings |
| `docs/32-phase8-ai-features.md` | Chatbot informasi sekolah, asisten konten AI, dan pencarian AI |
| `docs/38-production-operations.md` | Deployment, backup, restore, rollback, retensi, dan respons insiden |

## Struktur Route Admin

| Metode | URL | Nama Route | Middleware |
|---|---|---|---|
| GET | `/admin/login` | `admin.login` | guest |
| POST | `/admin/login` | `admin.login.store` | guest |
| POST | `/admin/logout` | `admin.logout` | auth |
| GET | `/admin` | `admin.dashboard` | auth |
| POST | `/admin/ai/content-assistant` | `admin.ai.content-assistant` | auth |
| GET | `/admin/pages` | `admin.pages.index` | auth |
| GET | `/admin/pages/create` | `admin.pages.create` | auth |
| POST | `/admin/pages` | `admin.pages.store` | auth |
| GET | `/admin/pages/{page}/edit` | `admin.pages.edit` | auth |
| PUT/PATCH | `/admin/pages/{page}` | `admin.pages.update` | auth |
| DELETE | `/admin/pages/{page}` | `admin.pages.destroy` | auth |
| GET | `/admin/categories` | `admin.categories.index` | auth |
| GET | `/admin/categories/create` | `admin.categories.create` | auth |
| POST | `/admin/categories` | `admin.categories.store` | auth |
| GET | `/admin/categories/{category}/edit` | `admin.categories.edit` | auth |
| PUT/PATCH | `/admin/categories/{category}` | `admin.categories.update` | auth |
| DELETE | `/admin/categories/{category}` | `admin.categories.destroy` | auth |
| GET | `/admin/posts` | `admin.posts.index` | auth |
| GET | `/admin/posts/create` | `admin.posts.create` | auth |
| POST | `/admin/posts` | `admin.posts.store` | auth |
| GET | `/admin/posts/{post}/edit` | `admin.posts.edit` | auth |
| PUT/PATCH | `/admin/posts/{post}` | `admin.posts.update` | auth |
| DELETE | `/admin/posts/{post}` | `admin.posts.destroy` | auth |
| GET | `/admin/announcements` | `admin.announcements.index` | auth |
| GET | `/admin/announcements/create` | `admin.announcements.create` | auth |
| POST | `/admin/announcements` | `admin.announcements.store` | auth |
| GET | `/admin/announcements/{announcement}/edit` | `admin.announcements.edit` | auth |
| PUT/PATCH | `/admin/announcements/{announcement}` | `admin.announcements.update` | auth |
| DELETE | `/admin/announcements/{announcement}` | `admin.announcements.destroy` | auth |
| GET | `/admin/agendas` | `admin.agendas.index` | auth |
| GET | `/admin/agendas/create` | `admin.agendas.create` | auth |
| POST | `/admin/agendas` | `admin.agendas.store` | auth |
| GET | `/admin/agendas/{agenda}/edit` | `admin.agendas.edit` | auth |
| PUT/PATCH | `/admin/agendas/{agenda}` | `admin.agendas.update` | auth |
| DELETE | `/admin/agendas/{agenda}` | `admin.agendas.destroy` | auth |
| GET | `/admin/staff-members` | `admin.staff-members.index` | auth |
| GET | `/admin/staff-members/create` | `admin.staff-members.create` | auth |
| POST | `/admin/staff-members` | `admin.staff-members.store` | auth |
| GET | `/admin/staff-members/{staff_member}/edit` | `admin.staff-members.edit` | auth |
| PUT/PATCH | `/admin/staff-members/{staff_member}` | `admin.staff-members.update` | auth |
| DELETE | `/admin/staff-members/{staff_member}` | `admin.staff-members.destroy` | auth |
| GET | `/admin/facilities` | `admin.facilities.index` | auth |
| GET | `/admin/facilities/create` | `admin.facilities.create` | auth |
| POST | `/admin/facilities` | `admin.facilities.store` | auth |
| GET | `/admin/facilities/{facility}/edit` | `admin.facilities.edit` | auth |
| PUT/PATCH | `/admin/facilities/{facility}` | `admin.facilities.update` | auth |
| DELETE | `/admin/facilities/{facility}` | `admin.facilities.destroy` | auth |
| GET | `/admin/achievements` | `admin.achievements.index` | auth |
| GET | `/admin/achievements/create` | `admin.achievements.create` | auth |
| POST | `/admin/achievements` | `admin.achievements.store` | auth |
| GET | `/admin/achievements/{achievement}/edit` | `admin.achievements.edit` | auth |
| PUT/PATCH | `/admin/achievements/{achievement}` | `admin.achievements.update` | auth |
| DELETE | `/admin/achievements/{achievement}` | `admin.achievements.destroy` | auth |
| GET | `/admin/downloads` | `admin.downloads.index` | auth |
| GET | `/admin/downloads/create` | `admin.downloads.create` | auth |
| POST | `/admin/downloads` | `admin.downloads.store` | auth |
| GET | `/admin/downloads/{download}/edit` | `admin.downloads.edit` | auth |
| PUT/PATCH | `/admin/downloads/{download}` | `admin.downloads.update` | auth |
| DELETE | `/admin/downloads/{download}` | `admin.downloads.destroy` | auth |
| GET | `/admin/site-settings` | `admin.site-settings.edit` | auth |
| PUT | `/admin/site-settings` | `admin.site-settings.update` | auth |

## Route Publik

| Metode | URL | Nama Route | Keterangan |
|---|---|---|---|
| GET | `/` | `home` | Beranda |
| GET | `/halaman/{page:slug}` | `pages.show` | Halaman statis |
| GET | `/berita` | `posts.index` | Daftar berita |
| GET | `/berita/{post:slug}` | `posts.show` | Detail berita |
| GET | `/berita/kategori/{category:slug}` | `posts.category` | Filter berita per kategori |
| GET | `/pengumuman` | `announcements.index` | Daftar pengumuman |
| GET | `/pengumuman/{announcement:slug}` | `announcements.show` | Detail pengumuman |
| GET | `/agenda` | `agendas.index` | Daftar agenda |
| GET | `/agenda/{agenda:slug}` | `agendas.show` | Detail agenda |
| GET | `/guru-dan-staf` | `staff-members.index` | Daftar guru dan staf |
| GET | `/guru-dan-staf/{staffMember:slug}` | `staff-members.show` | Detail guru/staf |
| GET | `/fasilitas` | `facilities.index` | Daftar fasilitas |
| GET | `/fasilitas/{facility:slug}` | `facilities.show` | Detail fasilitas |
| GET | `/prestasi` | `achievements.index` | Daftar prestasi |
| GET | `/prestasi/{achievement:slug}` | `achievements.show` | Detail prestasi |
| GET | `/unduhan` | `downloads.index` | Daftar unduhan |
| GET | `/unduhan/{download:slug}` | `downloads.show` | Detail unduhan |
| GET | `/unduhan/{download:slug}/file` | `downloads.file` | Unduh file |
| GET | `/cari` | `search.index` | Pencarian publik dengan fallback database dan ringkasan AI ketika aktif |
| POST | `/chatbot/sekolah` | `chatbot.school` | Endpoint chatbot informasi sekolah |
| POST | `/chatbot/ppdb/isi` | `chatbot.ppdb.entry` | Pengisian data PPDB terpandu dengan handoff formulir |
| POST | `/chatbot/pengaduan/isi` | `chatbot.complaint.entry` | Pengisian laporan pengaduan terpandu tanpa AI |

## Teknologi

- Laravel 13
- PHP 8.3
- Bootstrap 5
- Font Awesome Free
- Vite
- MariaDB
- Docker Compose
