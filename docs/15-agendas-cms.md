# Agendas CMS

## Tujuan

Modul Agendas CMS menyediakan CRUD untuk agenda dan kegiatan terjadwal sekolah. Contoh penggunaan:

- Upacara.
- Rapat guru.
- Rapat wali murid.
- Ujian.
- Pembagian rapor.
- Kegiatan siswa.
- Lomba.
- Libur sekolah.
- Kunjungan atau kegiatan luar sekolah.

Agenda berbeda dari Pengumuman:
- Pengumuman memiliki periode tampil.
- Agenda memiliki waktu pelaksanaan kegiatan.
- Agenda yang sudah selesai tetap dapat ditampilkan dalam arsip publik.
- Tidak ada sistem pendaftaran peserta pada tugas ini.

## Struktur Data

Tabel `agendas`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, auto-increment | Primary key |
| `author_id` | bigint, nullable, foreign key to `users` | Penulis (nullOnDelete) |
| `title` | string(255), required | Judul agenda |
| `slug` | string(255), unique, required | Slug untuk URL publik |
| `summary` | text, nullable | Ringkasan agenda |
| `description` | longText, required | Deskripsi agenda |
| `location` | string(255), nullable | Lokasi kegiatan |
| `status` | string(20), default `draft` | `draft` atau `published` |
| `published_at` | timestamp, nullable | Waktu publikasi |
| `starts_at` | datetime, required | Waktu mulai kegiatan |
| `ends_at` | datetime, nullable | Waktu selesai kegiatan |
| `is_featured` | boolean, default false | Tandai sebagai agenda unggulan |
| `created_at` | timestamp | Laravel timestamp |
| `updated_at` | timestamp | Laravel timestamp |

Index: `status`, `published_at`, `starts_at`, `ends_at`, `is_featured`.

## Status Draft dan Published

### Draft

- Tidak dapat dilihat publik.
- Tidak muncul di daftar agenda publik.
- `published_at` harus null.

### Published

- Saat pertama dipublikasikan, `published_at` diisi dengan waktu server jika kosong.
- Jika tetap published saat diedit, pertahankan `published_at`.
- Jika dikembalikan menjadi draft, kosongkan `published_at`.
- Agenda publik hanya dapat ditampilkan jika `published_at <= now()`.
- Waktu pelaksanaan agenda tidak menentukan status publish.
- Agenda yang sudah selesai tetap dapat ditampilkan sebagai arsip selama statusnya published.

## Status Waktu Kegiatan

Status waktu ditentukan melalui method `timeStatus()` pada model, bukan kolom terpisah.

### Akan Datang

```
starts_at > now()
```

### Sedang Berlangsung

Jika `ends_at` diisi:

```
starts_at <= now() && ends_at >= now()
```

Jika `ends_at` kosong, agenda tidak dianggap sedang berlangsung setelah waktu mulai lewat.

### Selesai

Jika `ends_at` diisi:

```
ends_at < now()
```

Jika `ends_at` kosong:

```
starts_at <= now()
```

## Slug

Aturan slug:

- Dibuat otomatis dari judul jika slug dikosongkan.
- Format: huruf kecil dan tanda hubung (`lowercase-and-dash`).
- Harus unik (validasi update mengabaikan record yang sedang diedit).
- Admin boleh menentukan slug.
- Slug tidak berubah hanya karena judul berubah.
- Konflik diberikan suffix numerik.
- Tidak boleh kosong.
- Tidak boleh menggunakan kata terlarang: `admin`, `login`, `logout`, `halaman`, `berita`, `kategori`, `pengumuman`, `agenda`, `guru`, `fasilitas`, `prestasi`, `unduhan`, `up`, `storage`.

## Author

- Saat create, `author_id` diisi dengan ID admin yang login.
- Saat update, `author_id` tidak boleh diubah.
- `author_id` nullable — author dapat dihapus tanpa menghapus agenda.
- Jika author ada, namanya ditampilkan di halaman publik.

## Featured Flag

- `is_featured` adalah boolean, default false.
- Ditampilkan di admin index dengan ikon bintang.
- Tidak ada perlakuan khusus di halaman publik untuk tugas ini selain indikator.

## Route Admin

Semua route admin menggunakan prefix `/admin` dan middleware `auth`.

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/admin/agendas` | `admin.agendas.index` | `AgendaController@index` |
| GET | `/admin/agendas/create` | `admin.agendas.create` | `AgendaController@create` |
| POST | `/admin/agendas` | `admin.agendas.store` | `AgendaController@store` |
| GET | `/admin/agendas/{agenda}/edit` | `admin.agendas.edit` | `AgendaController@edit` |
| PUT/PATCH | `/admin/agendas/{agenda}` | `admin.agendas.update` | `AgendaController@update` |
| DELETE | `/admin/agendas/{agenda}` | `admin.agendas.destroy` | `AgendaController@destroy` |

Tidak ada route `admin.agendas.show`.

## Route Publik

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/agenda` | `agendas.index` | `PublicAgendaController@index` |
| GET | `/agenda/{agenda:slug}` | `agendas.show` | `PublicAgendaController@show` |

## Halaman Daftar Publik

Halaman daftar memiliki dua tab berbasis query parameter `status`:

- **Upcoming** (default): Menampilkan agenda yang sedang berlangsung (di urutan atas) dan agenda mendatang, diurutkan dari waktu terdekat.
- **Arsip** (`status=past`): Menampilkan agenda yang sudah selesai, diurutkan dari waktu paling baru.

Pagination menggunakan 12 item per halaman.

## Search, Filter, dan Pagination

### Admin

- Search berdasarkan title, slug, atau location.
- Filter status (draft/published).
- Filter waktu (upcoming/ongoing/past).
- Filter featured.
- Pagination 15 per halaman.
- Eager loading `author`.
- Query string tetap saat pagination.

### Publik

- Hanya menampilkan agenda yang published.
- Pagination 12 per halaman.
- Eager loading `author`.

## Rendering Aman

Deskripsi agenda di-render dengan:

```blade
{!! nl2br(e($agenda->description)) !!}
```

Pola ini meng-escape konten terlebih dahulu (`e()`) lalu mengonversi baris baru menjadi `<br>`. Tidak ada raw HTML dari input admin.

## Timezone

Semua input dan display waktu menggunakan timezone `Asia/Jakarta`. Input admin menggunakan `datetime-local`. Data disimpan dalam UTC (Laravel default).

## Cara Menjalankan Test

```bash
# Hanya test Agenda
docker compose exec -T app php artisan test --filter=AgendaTest

# Seluruh test suite
docker compose exec -T app php artisan test
```

## Hal yang Sengaja Belum Didukung

- Upload gambar.
- Rich-text editor.
- Kategori agenda.
- Recurrence atau pengulangan acara.
- Registrasi peserta.
- Google Calendar integration.
- Soft delete / trash.
- Pemberitahuan otomatis.
- Sitemap.
- Related agendas.