# Achievements CMS

## Tujuan

Modul Achievements CMS menyediakan CRUD untuk prestasi resmi sekolah, siswa, guru, atau tim. Contoh penggunaan:

- Juara lomba siswa.
- Prestasi akademik.
- Prestasi nonakademik.
- Penghargaan guru.
- Penghargaan sekolah.

Tidak ada foto, sertifikat, atau upload file hingga Phase 3.

## Privasi Penerima Prestasi

Modul ini tidak menyimpan identitas sensitif:

- NIK, NISN, NIP tidak disimpan.
- Alamat, nomor telepon, email pribadi tidak disimpan.
- Tanggal lahir tidak disimpan.
- Dokumen sertifikat tidak disimpan.

Nama publik penerima hanya disimpan bila memang akan ditampilkan.

Aturan:

- `recipient_name` nullable.
- `show_recipient_name` default false.
- Nama hanya tampil publik jika `show_recipient_name = true`.
- Admin form memberikan penjelasan tentang kebijakan persetujuan.
- Test memastikan nama disembunyikan ketika flag false.

## Struktur Data

Tabel `achievements`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, auto-increment | Primary key |
| `title` | string(255), required | Judul prestasi |
| `slug` | string(255), unique, required | Slug untuk URL publik |
| `category` | string, required | AchievementCategory enum |
| `level` | string, required | AchievementLevel enum |
| `recipient_type` | string, required | AchievementRecipientType enum |
| `recipient_name` | string(255), nullable | Nama penerima |
| `show_recipient_name` | boolean, default false | Tampilkan nama publik |
| `organizer` | string(255), nullable | Penyelenggara |
| `achievement_date` | date, required | Tanggal prestasi |
| `summary` | string(500), nullable | Ringkasan prestasi |
| `description` | text, nullable | Deskripsi prestasi |
| `status` | string(20), default `draft` | `draft` atau `published` |
| `published_at` | timestamp, nullable | Waktu publikasi |
| `is_featured` | boolean, default false | Prestasi unggulan |
| `is_public` | boolean, default true | Status tampil publik |
| `sort_order` | unsigned int, default 0 | Urutan tampil |
| `created_at` | timestamp | Laravel timestamp |
| `updated_at` | timestamp | Laravel timestamp |

Index: `category`, `level`, `recipient_type`, `status`, `published_at`, `achievement_date`, `is_featured`, `is_public`.

## Enum AchievementCategory

| Value | Label |
|---|---|
| `academic` | Akademik |
| `non_academic` | Nonakademik |
| `institutional` | Kelembagaan |

## Enum AchievementLevel

| Value | Label |
|---|---|
| `school` | Sekolah |
| `subdistrict` | Kecamatan |
| `district` | Kabupaten |
| `province` | Provinsi |
| `national` | Nasional |
| `international` | Internasional |

## Enum AchievementRecipientType

| Value | Label |
|---|---|
| `student` | Siswa |
| `teacher` | Guru |
| `team` | Tim |
| `school` | Sekolah |

## Enum AchievementStatus

| Value | Label |
|---|---|
| `draft` | Draf |
| `published` | Terbit |

## Status Publikasi

### Draft

- Tidak dapat dilihat publik (404).
- Tidak muncul di daftar publik.
- `published_at` harus null.

### Published

- Saat pertama dipublikasikan, `published_at` diisi dengan waktu server.
- Jika tetap published saat diedit, pertahankan `published_at`.
- Jika dikembalikan menjadi draft, kosongkan `published_at`.
- Prestasi publik hanya dapat ditampilkan jika `published_at <= now()`.
- `achievement_date` adalah tanggal prestasi, bukan waktu publikasi.

## Visibilitas Publik

Prestasi dapat dilihat publik hanya jika:

```
status = published
published_at tidak null
published_at <= now()
is_public = true
```

## Featured Flag

- `is_featured` adalah boolean, default false.
- Prestasi featured muncul lebih dulu di halaman publik.
- Ordering publik: `is_featured DESC`, `achievement_date DESC`, `sort_order ASC`, `id DESC`.

## Slug

Aturan slug:

- Dibuat otomatis dari judul jika slug dikosongkan.
- Format: huruf kecil dan tanda hubung (`lowercase-and-dash`).
- Harus unik (validasi update mengabaikan record yang sedang diedit).
- Admin boleh mengubah slug.
- Perubahan judul tidak mengubah slug secara otomatis.
- Konflik slug diberi suffix numerik.
- Tidak boleh menghasilkan slug kosong.

Slug terlarang: `admin`, `login`, `logout`, `halaman`, `berita`, `kategori`, `pengumuman`, `agenda`, `guru`, `staf`, `guru-dan-staf`, `fasilitas`, `prestasi`, `unduhan`, `up`, `storage`.

## Route Admin

Semua route admin menggunakan prefix `/admin` dan middleware `auth`.

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/admin/achievements` | `admin.achievements.index` | `AchievementController@index` |
| GET | `/admin/achievements/create` | `admin.achievements.create` | `AchievementController@create` |
| POST | `/admin/achievements` | `admin.achievements.store` | `AchievementController@store` |
| GET | `/admin/achievements/{achievement}/edit` | `admin.achievements.edit` | `AchievementController@edit` |
| PUT/PATCH | `/admin/achievements/{achievement}` | `admin.achievements.update` | `AchievementController@update` |
| DELETE | `/admin/achievements/{achievement}` | `admin.achievements.destroy` | `AchievementController@destroy` |

Tidak ada route `admin.achievements.show`.

## Route Publik

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/prestasi` | `achievements.index` | `PublicAchievementController@index` |
| GET | `/prestasi/{achievement:slug}` | `achievements.show` | `PublicAchievementController@show` |

## Search, Filter, Ordering, dan Pagination

### Admin

- Search berdasarkan title, slug, recipient name, atau organizer.
- Filter kategori.
- Filter tingkat.
- Filter jenis penerima.
- Filter status (draft/published).
- Filter featured.
- Filter publik/private.
- Pagination 15 per halaman.
- Query string tetap saat pagination.
- Ordering: `updated_at DESC`.

### Publik

- Hanya menampilkan prestasi published dan public.
- Filter kategori, tingkat, dan jenis penerima.
- Ordering: featured lalu achievement_date terbaru.
- Pagination 12 per halaman.

## Rendering Deskripsi Aman

Deskripsi di-render dengan:

```blade
{!! nl2br(e($achievement->description)) !!}
```

Pola ini meng-escape konten terlebih dahulu (`e()`) lalu mengonversi baris baru menjadi `<br>`. Tidak ada raw HTML dari input admin.

## Cara Menjalankan Test

```bash
# Hanya test Achievement
docker compose exec -T app php artisan test --filter=AchievementTest

# Seluruh test suite
docker compose exec -T app php artisan test
```

## Hal yang Sengaja Belum Didukung

- Upload gambar, sertifikat, atau file (Phase 3).
- NIK, NISN, NIP, atau data identitas sensitif.
- Rich-text editor.
- Kategori atau tag terpisah.
- Soft delete / trash.
- Scheduled publishing worker.
- Export/import data.
- Multiple recipients.
- Peringkat/juara terstruktur.
- Poin atau skor.