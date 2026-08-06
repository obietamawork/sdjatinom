# Downloads CMS

## Tujuan

Modul Downloads CMS menyediakan CRUD untuk dokumen publik sekolah yang dapat diunduh. Contoh penggunaan:

- Formulir umum.
- Kalender pendidikan.
- Jadwal.
- Tata tertib.
- Panduan.
- Surat edaran publik.
- Materi informasi sekolah.
- Laporan publik.

Downloads bukan tempat menyimpan dokumen PPDB, data pribadi, atau dokumen internal rahasia.

## Struktur Data

Tabel `downloads`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, auto-increment | Primary key |
| `author_id` | bigint, nullable, foreign key to `users` | Penulis (nullOnDelete) |
| `title` | string(255), required | Judul unduhan |
| `slug` | string(255), unique, required | Slug untuk URL publik |
| `category` | string | DownloadCategory enum |
| `description` | text, nullable | Deskripsi unduhan |
| `file_disk` | string | Disk penyimpanan |
| `file_path` | string | Path file tersimpan |
| `original_name` | string | Nama file asli |
| `mime_type` | string | MIME type |
| `extension` | string | Ekstensi file |
| `file_size` | unsigned bigint | Ukuran file dalam bytes |
| `status` | string(20), default `draft` | `draft` atau `published` |
| `published_at` | timestamp, nullable | Waktu publikasi |
| `sort_order` | unsigned int, default 0 | Urutan tampil |
| `download_count` | unsigned bigint, default 0 | Jumlah unduhan |
| `created_at` | timestamp | Laravel timestamp |
| `updated_at` | timestamp | Laravel timestamp |

Index: `category`, `status`, `published_at`, `sort_order`.

## Enum DownloadCategory

| Value | Label |
|---|---|
| `form` | Formulir |
| `guide` | Panduan |
| `schedule` | Jadwal |
| `circular` | Surat Edaran |
| `policy` | Kebijakan atau Tata Tertib |
| `report` | Laporan |
| `other` | Lainnya |

## Enum DownloadStatus

| Value | Label |
|---|---|
| `draft` | Draf |
| `published` | Terbit |

## Status Publikasi

### Draft

- `published_at = null`.
- Tidak tampil publik.
- File tidak dapat diunduh publik.

### Published

- Saat pertama dipublikasikan, isi `published_at`.
- Bila tetap published, pertahankan tanggal lama.
- Bila kembali draft, kosongkan `published_at`.

## Visibilitas Publik

Unduhan dapat dilihat publik hanya jika:

```
status = published
published_at tidak null
published_at <= now()
```

## Format File

Hanya format yang diizinkan:

- PDF
- DOCX
- XLSX
- PPTX
- CSV

Dilarang: PHP, HTML, SVG, ZIP, executable, dan macro-enabled Office documents.

## Penyimpanan File

- Disk `downloads` dengan root `storage/app/private/downloads`.
- File tidak pernah disimpan di `public_html`.
- Nama file acak (random 40 karakter + ekstensi).
- Nama asli disimpan hanya sebagai metadata.
- File dikirim melalui controlled download route.

## Lifecycle File

Service `DownloadFileService` menangani:

- Menyimpan file baru dengan nama acak.
- Mengganti file (file lama dihapus setelah update berhasil).
- Menghapus file saat record dihapus.
- Pengecekan keberadaan file sebelum download.
- Tidak menerima raw path dari controller.

## Slug

- Otomatis dari title bila slug dikosongkan.
- Format: lowercase dash.
- Unik, tidak berubah ketika title berubah kecuali slug diedit.
- Konflik menggunakan suffix numerik.
- Slug terlarang: `admin`, `login`, `logout`, `halaman`, `berita`, `kategori`, `pengumuman`, `agenda`, `guru`, `staf`, `guru-dan-staf`, `fasilitas`, `prestasi`, `unduhan`, `pengaturan`, `dashboard`, `up`, `storage`.

## Route Admin

Semua route admin menggunakan prefix `/admin` dan middleware `auth`.

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/admin/downloads` | `admin.downloads.index` | `DownloadController@index` |
| GET | `/admin/downloads/create` | `admin.downloads.create` | `DownloadController@create` |
| POST | `/admin/downloads` | `admin.downloads.store` | `DownloadController@store` |
| GET | `/admin/downloads/{download}/edit` | `admin.downloads.edit` | `DownloadController@edit` |
| PUT/PATCH | `/admin/downloads/{download}` | `admin.downloads.update` | `DownloadController@update` |
| DELETE | `/admin/downloads/{download}` | `admin.downloads.destroy` | `DownloadController@destroy` |

## Route Publik

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/unduhan` | `downloads.index` | `PublicDownloadController@index` |
| GET | `/unduhan/{download:slug}` | `downloads.show` | `PublicDownloadController@show` |
| GET | `/unduhan/{download:slug}/file` | `downloads.file` | `PublicDownloadController@file` |

## Search, Filter, dan Pagination

### Admin

- Search berdasarkan title, slug, atau original filename.
- Filter kategori.
- Filter status.
- Pagination 15 per halaman.
- Query string tetap.

### Publik

- Hanya menampilkan published.
- Filter kategori.
- Pagination 12 per halaman.
- Ordering: sort_order ASC, published_at DESC, title ASC, id DESC.

## Rendering Aman

Deskripsi di-render dengan:

```blade
{!! nl2br(e($download->description)) !!}
```

## Cara Menjalankan Test

```bash
# Hanya test Download
docker compose exec -T app php artisan test --filter=DownloadTest

# Seluruh test suite
docker compose exec -T app php artisan test
```

## Hal yang Sengaja Belum Didukung

- Upload gambar.
- Preview server-side.
- PDF parser.
- Antivirus scanning.
- Archive extraction.
- Soft delete.
- Multiple file upload.
- File versioning.
- Watermark.
- Download statistics (beyond count).
- Integration with media library.