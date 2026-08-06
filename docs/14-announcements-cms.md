# Announcements CMS

## Tujuan

Modul Announcements CMS menyediakan CRUD untuk pengumuman sekolah. Contoh penggunaan:

- Libur sekolah.
- Perubahan jadwal.
- Rapat wali murid.
- Pengambilan rapor.
- Informasi ujian.
- Informasi administratif sekolah.

Pengumuman berbeda dari Posts/Berita:
- Berita bersifat kronologis dan dokumentatif.
- Pengumuman bersifat informatif, dapat diprioritaskan, dan dapat memiliki periode tampil.

Tidak ada upload gambar pada modul ini.

## Struktur Data

Tabel `announcements`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, auto-increment | Primary key |
| `author_id` | bigint, nullable, foreign key to `users` | Penulis (nullOnDelete) |
| `title` | string(255), required | Judul pengumuman |
| `slug` | string(255), unique, required | Slug untuk URL publik |
| `summary` | text, nullable | Ringkasan pengumuman |
| `content` | longText, required | Konten pengumuman |
| `status` | string(20), default `draft` | `draft` atau `published` |
| `published_at` | timestamp, nullable | Waktu publikasi |
| `starts_at` | timestamp, nullable | Waktu mulai tampil |
| `ends_at` | timestamp, nullable | Waktu selesai tampil |
| `is_pinned` | boolean, default false | Prioritaskan di urutan atas |
| `created_at` | timestamp | Laravel timestamp |
| `updated_at` | timestamp | Laravel timestamp |

Index: `status`, `published_at`, `starts_at`, `ends_at`, `is_pinned`.

## Status Draft dan Published

### Draft

- Tidak dapat dilihat publik.
- Tidak muncul dalam daftar publik.
- `published_at` harus null.

### Published

- Saat pertama kali dipublikasikan, `published_at` diisi dengan waktu server jika masih null.
- Jika tetap published saat diedit, pertahankan nilai `published_at`.
- Jika dikembalikan menjadi draft, kosongkan `published_at`.

## Periode Tampil

Aturan visibilitas publik:

Pengumuman dapat dilihat publik hanya jika:

```
status = published
published_at tidak null
published_at <= now()
starts_at null atau starts_at <= now()
ends_at null atau ends_at >= now()
```

Aturan validasi:

- `starts_at` nullable dan harus berupa tanggal/waktu valid.
- `ends_at` nullable dan harus berupa tanggal/waktu valid.
- Jika keduanya diisi, `ends_at` harus setelah atau sama dengan `starts_at`.
- Menggunakan timezone aplikasi `Asia/Jakarta`.

Status tampilan admin:

| Status | Kondisi |
|---|---|
| Draf | `status = draft` |
| Terjadwal | `published` dan `starts_at` di masa depan |
| Aktif | `published` dan sedang dalam periode tampil |
| Berakhir | `published` dan `ends_at` sudah lewat |

## Pinned Behavior

- `is_pinned` adalah boolean, default false.
- Pengumuman pinned muncul lebih dulu di halaman publik.
- Ordering publik: `is_pinned DESC`, `starts_at DESC` (nulls last), `published_at DESC`, `id DESC`.

## Slug

Aturan slug:

- Dibuat otomatis dari judul jika slug dikosongkan.
- Format: huruf kecil dan tanda hubung (`lowercase-and-dash`).
- Harus unik (validasi update mengabaikan record yang sedang diedit).
- Admin boleh menentukan slug.
- Slug tidak berubah hanya karena judul berubah.
- Slug berubah hanya jika field slug diedit.
- Konflik diberi suffix numerik.
- Tidak boleh kosong.
- Tidak boleh menggunakan kata terlarang: `admin`, `login`, `logout`, `halaman`, `berita`, `kategori`, `pengumuman`, `agenda`, `up`, `storage`.

## Author

- Saat create, `author_id` diisi dengan ID admin yang login.
- Saat update, `author_id` tidak boleh diubah.
- `author_id` nullable — author dapat dihapus tanpa menghapus pengumuman.
- Jika author ada, namanya ditampilkan di halaman publik.

## Route Admin

Semua route admin menggunakan prefix `/admin` dan middleware `auth`.

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/admin/announcements` | `admin.announcements.index` | `AnnouncementController@index` |
| GET | `/admin/announcements/create` | `admin.announcements.create` | `AnnouncementController@create` |
| POST | `/admin/announcements` | `admin.announcements.store` | `AnnouncementController@store` |
| GET | `/admin/announcements/{announcement}/edit` | `admin.announcements.edit` | `AnnouncementController@edit` |
| PUT/PATCH | `/admin/announcements/{announcement}` | `admin.announcements.update` | `AnnouncementController@update` |
| DELETE | `/admin/announcements/{announcement}` | `admin.announcements.destroy` | `AnnouncementController@destroy` |

Tidak ada route `admin.announcements.show`.

## Route Publik

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/pengumuman` | `announcements.index` | `PublicAnnouncementController@index` |
| GET | `/pengumuman/{announcement:slug}` | `announcements.show` | `PublicAnnouncementController@show` |

## Search, Filter, dan Pagination

### Admin

- Search berdasarkan title atau slug.
- Filter status (draft/published).
- Filter periode (semua/terjadwal/aktif/berakhir).
- Filter pinned.
- Pagination 15 per halaman.
- Eager loading `author`.

### Publik

- Hanya menampilkan pengumuman yang sedang terlihat publik.
- Pagination 12 per halaman.
- Eager loading `author`.

## Rendering Aman

Konten pengumuman di-render dengan:

```blade
{!! nl2br(e($announcement->content)) !!}
```

Pola ini meng-escape konten terlebih dahulu (`e()`) lalu mengonversi baris baru menjadi `<br>`. Tidak ada raw HTML dari input admin.

## Cara Menjalankan Test

```bash
# Hanya test Announcement
docker compose exec -T app php artisan test --filter=Announcement

# Seluruh test suite
docker compose exec -T app php artisan test
```

## Hal yang Sengaja Belum Didukung

- Upload gambar.
- Rich-text editor.
- Kategori atau tag.
- Soft delete / trash.
- Scheduled publishing worker (visibilitas ditentukan query).
- Queue atau cron untuk aktivasi/penonaktifan.
- Multi-author.
- Import/export.
- Notifikasi.
- Sitemap.
- Related announcements.