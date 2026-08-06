# Pages CMS

## Tujuan

Modul Pages CMS menyediakan CRUD untuk halaman statis sekolah. Contoh penggunaan:

- Profil sekolah.
- Visi dan misi.
- Sejarah sekolah.
- Sambutan kepala sekolah.
- Sarana dan prasarana.
- Informasi lain yang bersifat halaman tetap.

## Struktur Data

Tabel `pages`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, auto-increment | Primary key |
| `title` | string(255), required | Judul halaman |
| `slug` | string(255), unique, required | Slug untuk URL publik |
| `excerpt` | text, nullable | Ringkasan halaman |
| `content` | longText, required | Konten halaman |
| `status` | string(20), default `draft` | `draft` atau `published` |
| `published_at` | timestamp, nullable | Waktu publikasi |
| `show_in_navigation` | boolean, default false | Tampilkan di menu navigasi publik |
| `sort_order` | unsigned int, default 0 | Urutan di menu navigasi |
| `created_at` | timestamp | Laravel timestamp |
| `updated_at` | timestamp | Laravel timestamp |

## Status Draft dan Published

### Draft

- Tidak dapat dibuka oleh pengunjung (404).
- `published_at` harus `null`.

### Published

- Dapat dibuka oleh pengunjung.
- Jika pertama kali dipublikasikan dan `published_at` kosong, diisi dengan waktu saat ini.
- Halaman hanya dianggap publik apabila `status = published` **dan** `published_at <= now()`.
- Saat dikembalikan ke draft, `published_at` diisi `null`.

## Aturan Slug

- Dibuat otomatis dari judul jika slug dikosongkan.
- Admin boleh mengubah slug.
- Format: huruf kecil dan tanda hubung (`lowercase-and-dash`).
- Harus unik (validasi update mengabaikan record yang sedang diedit).
- Tidak boleh kosong.

## Route

### Admin (prefix `/admin`, middleware `auth`)

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/admin/pages` | `admin.pages.index` | `PageController@index` |
| GET | `/admin/pages/create` | `admin.pages.create` | `PageController@create` |
| POST | `/admin/pages` | `admin.pages.store` | `PageController@store` |
| GET | `/admin/pages/{page}/edit` | `admin.pages.edit` | `PageController@edit` |
| PUT/PATCH | `/admin/pages/{page}` | `admin.pages.update` | `PageController@update` |
| DELETE | `/admin/pages/{page}` | `admin.pages.destroy` | `PageController@destroy` |

### Publik

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/halaman/{page:slug}` | `pages.show` | `PublicPageController@show` |

## Keamanan Rendering Konten

Konten halaman diperlakukan sebagai teks biasa. Pada Blade, konten di-render dengan:

```blade
{!! nl2br(e($page->content)) !!}
```

Pola ini meng-escape konten terlebih dahulu (`e()`) lalu mengonversi baris baru menjadi `<br>`. Tidak ada raw HTML dari input admin.

## Navigasi Publik

Halaman published dengan `show_in_navigation = true` muncul di menu navigasi publik. Urutan berdasarkan `sort_order ASC, title ASC`. Navigasi diimplementasikan dengan View Composer di `AppServiceProvider` yang membagikan data `$navigationPages` ke `components.public.navbar`.

## Cara Menjalankan Test Pages

```bash
# Hanya test Pages
docker compose exec -T app php artisan test --filter=PageTest

# Seluruh test suite
docker compose exec -T app php artisan test
```

## Hal yang Sengaja Belum Didukung

- Rich-text editor (CKEditor, TinyMCE, Quill, dll).
- Markdown parser.
- Featured image atau media upload.
- Revision history.
- Soft delete / trash.
- Scheduled publishing worker.
- Page builder.
- Dynamic menu builder.
- Multilingual content.
- SEO sitemap.
- Redirect history untuk slug yang berubah.