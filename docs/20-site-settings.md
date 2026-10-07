# Site Settings

## Tujuan

Modul Site Settings menyimpan identitas dan informasi kontak resmi website sekolah.

Bukan tempat menyimpan secret, API key, password, atau konfigurasi server.

## Struktur Data

Tabel `site_settings`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, auto-increment | Primary key |
| `setting_key` | string(50), unique | Nilai tetap `main` |
| `school_name` | string(255), required | Nama sekolah |
| `school_short_name` | string(100), nullable | Nama singkat |
| `tagline` | string(255), nullable | Tagline sekolah |
| `principal_name` | string(255), nullable | Kepala sekolah |
| `address` | text, nullable | Alamat |
| `phone` | string(50), nullable | Telepon resmi |
| `email` | string(255), nullable | Email resmi |
| `office_hours` | string(255), nullable | Jam layanan |
| `maps_url` | string(500), nullable | Google Maps |
| `maps_embed_url` | string(1000), nullable | URL sematan Google Maps |
| `facebook_url` | string(500), nullable | Facebook |
| `instagram_url` | string(500), nullable | Instagram |
| `youtube_url` | string(500), nullable | YouTube |
| `meta_description` | string(255), nullable | Meta description |
| `footer_text` | text, nullable | Teks footer |
| `created_at` | timestamp | Laravel timestamp |
| `updated_at` | timestamp | Laravel timestamp |

Hanya boleh ada satu row dengan `setting_key = main`.

## Service

`SiteSettingService` bertanggung jawab:

- Mengambil setting utama.
- Fallback jika row belum ada (school_name dari config app.name).
- Menyimpan update.
- Menjaga hanya satu row.
- Cache (24 jam) dan memoize dalam satu request.
- Membersihkan cache setelah update.

## Route Admin

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/admin/site-settings` | `admin.site-settings.edit` | `SiteSettingController@edit` |
| PUT | `/admin/site-settings` | `admin.site-settings.update` | `SiteSettingController@update` |

Tidak ada index, create, delete, atau public editing route.

## Validasi

- School name wajib, maksimal 255.
- Short name nullable, maksimal 100.
- Tagline nullable, maksimal 255.
- Principal name nullable, maksimal 255.
- Address nullable, maksimal 2000.
- Phone nullable, maksimal 50.
- Email nullable, valid email.
- Office hours nullable, maksimal 255.
- URL validasi format URL.
- Meta description maksimal 255.
- Footer text maksimal 2000.

## Layout Integration

- Navbar publik: nama sekolah.
- Footer: alamat, kontak, social links, footer text, copyright.
- Admin header: nama sekolah.
- Public layout meta description.
- Logo resmi tetap pada navbar, footer, panel admin, halaman masuk admin, dan ikon tab browser.

## Cara Menjalankan Test

```bash
# Hanya test SiteSetting
docker compose exec -T app php artisan test --filter=SiteSettingTest

# Seluruh test suite
docker compose exec -T app php artisan test
```

## Identitas Visual

Logo resmi berasal dari `public_html/images/logo-sdn1jatinom.jpeg` dengan ukuran asli
617 x 736 piksel. Tampilan mempertahankan rasio gambar melalui dimensi intrinsik dan
CSS responsif. Logo tidak diunggah melalui Site Settings agar identitas resmi tidak
dapat diganti tanpa peninjauan kode.

## Hal yang Sengaja Belum Didukung

- Logo atau favicon upload dinamis.
- Multiple settings groups.
- Arbitrary key-value pairs.
- Public editing.
- Secret storage.
