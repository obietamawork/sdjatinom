# Posts and Categories CMS

## Tujuan

Modul Posts and Categories CMS menyediakan CRUD untuk kategori berita dan berita sekolah. Publik dapat melihat daftar berita, detail berita, dan filter berdasarkan kategori.

## Struktur Categories

Tabel `categories`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, auto-increment | Primary key |
| `name` | string(150), required, unique | Nama kategori |
| `slug` | string(180), required, unique | Slug untuk URL publik |
| `description` | text, nullable | Deskripsi kategori |
| `is_active` | boolean, default true | Status aktif |
| `sort_order` | unsigned int, default 0 | Urutan tampilan |
| `created_at` | timestamp | Laravel timestamp |
| `updated_at` | timestamp | Laravel timestamp |

Index: `is_active`, `sort_order`.

## Struktur Posts

Tabel `posts`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, auto-increment | Primary key |
| `category_id` | bigint, foreign key to `categories` | Kategori berita (restrictOnDelete) |
| `author_id` | bigint, nullable, foreign key to `users` | Penulis (nullOnDelete) |
| `title` | string(255), required | Judul berita |
| `slug` | string(255), required, unique | Slug untuk URL publik |
| `excerpt` | text, nullable | Ringkasan berita |
| `content` | longText, required | Konten berita |
| `status` | string(20), default `draft` | `draft` atau `published` |
| `published_at` | timestamp, nullable | Waktu publikasi |
| `is_featured` | boolean, default false | Tandai sebagai berita unggulan |
| `created_at` | timestamp | Laravel timestamp |
| `updated_at` | timestamp | Laravel timestamp |

Index: `status`, `published_at`, `is_featured`.

## Relationships

- `Category hasMany Post`
- `Post belongsTo Category`
- `Post belongsTo User (author)`

## Slug

Aturan slug untuk kategori dan berita:

- Dibuat otomatis dari nama/judul jika slug dikosongkan.
- Admin boleh mengubah slug.
- Format: huruf kecil dan tanda hubung (`lowercase-and-dash`).
- Harus unik (validasi update mengabaikan record yang sedang diedit).
- Tidak boleh kosong.
- Tidak boleh menggunakan kata terlarang: `admin`, `login`, `logout`, `halaman`, `berita`, `kategori`, `up`, `storage`.

## Status Publikasi

### Draft

- Tidak dapat dibuka oleh pengunjung (404).
- Tidak muncul di daftar berita.
- `published_at` harus `null`.

### Published

- Dapat dibuka jika `published_at` tidak null dan `published_at <= now()`.
- Saat pertama dipublikasikan, `published_at` diisi dengan waktu server.
- Jika tetap published saat diedit, pertahankan waktu publikasi lama.
- Jika dikembalikan ke draft, kosongkan `published_at`.

## Category Active Behavior

- Kategori nonaktif tidak muncul di form pemilihan kategori (kecuali kategori yang sudah dipilih sebelumnya).
- Kategori nonaktif tidak dapat dipilih saat create atau update.
- Berita dalam kategori nonaktif tidak tampil di halaman publik.
- Filter kategori publik hanya menampilkan kategori aktif.

## Author

- Saat create, `author_id` diisi dengan ID admin yang login.
- Saat update, `author_id` tidak boleh diubah.
- `author_id` nullable — author dapat dihapus tanpa menghapus berita.
- Jika author ada, namanya ditampilkan di halaman publik.

## Featured Flag

- `is_featured` adalah boolean, default false.
- Ditampilkan di admin index dengan ikon bintang.
- Tidak ada perlakuan khusus di halaman publik untuk tugas ini.

## Route Admin

Semua route admin menggunakan prefix `/admin` dan middleware `auth`.

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/admin/categories` | `admin.categories.index` | `CategoryController@index` |
| GET | `/admin/categories/create` | `admin.categories.create` | `CategoryController@create` |
| POST | `/admin/categories` | `admin.categories.store` | `CategoryController@store` |
| GET | `/admin/categories/{category}/edit` | `admin.categories.edit` | `CategoryController@edit` |
| PUT/PATCH | `/admin/categories/{category}` | `admin.categories.update` | `CategoryController@update` |
| DELETE | `/admin/categories/{category}` | `admin.categories.destroy` | `CategoryController@destroy` |
| GET | `/admin/posts` | `admin.posts.index` | `PostController@index` |
| GET | `/admin/posts/create` | `admin.posts.create` | `PostController@create` |
| POST | `/admin/posts` | `admin.posts.store` | `PostController@store` |
| GET | `/admin/posts/{post}/edit` | `admin.posts.edit` | `PostController@edit` |
| PUT/PATCH | `/admin/posts/{post}` | `admin.posts.update` | `PostController@update` |
| DELETE | `/admin/posts/{post}` | `admin.posts.destroy` | `PostController@destroy` |

Tidak ada route `admin.categories.show` atau `admin.posts.show`.

## Route Publik

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/berita` | `posts.index` | `PublicPostController@index` |
| GET | `/berita/{post:slug}` | `posts.show` | `PublicPostController@show` |
| GET | `/berita/kategori/{category:slug}` | `posts.category` | `PublicPostController@category` |

## Search, Filter, dan Pagination

### Admin Categories

- Search berdasarkan nama atau slug.
- Filter aktif/nonaktif.
- Pagination 15 per halaman.

### Admin Posts

- Search berdasarkan judul atau slug.
- Filter status (draft/published).
- Filter kategori.
- Filter featured.
- Pagination 15 per halaman.
- Eager loading `category` dan `author`.

### Publik Posts

- Hanya menampilkan published posts dengan kategori aktif.
- Pagination 12 per halaman.
- Eager loading `category` dan `author`.

## Rendering Aman

Konten berita di-render dengan:

```blade
{!! nl2br(e($post->content)) !!}
```

Pola ini meng-escape konten terlebih dahulu (`e()`) lalu mengonversi baris baru menjadi `<br>`. Tidak ada raw HTML dari input admin.

## Penghapusan Kategori

- Kategori yang masih memiliki posts tidak dapat dihapus.
- Sistem menolak delete dengan pesan: "Kategori tidak dapat dihapus karena masih digunakan oleh berita."
- Kategori kosong dapat dihapus.

## Cara Menjalankan Test

```bash
# Hanya test Categories
docker compose exec -T app php artisan test --filter=CategoryTest

# Hanya test Posts
docker compose exec -T app php artisan test --filter=PostTest

# Seluruh test suite
docker compose exec -T app php artisan test
```

## Hal yang Sengaja Belum Didukung

- Featured image atau upload gambar.
- Rich-text editor.
- Tags.
- Comments.
- Revision history.
- Soft delete / trash.
- Scheduled publishing worker.
- RSS feed.
- Sitemap.
- Homepage news section.
- Related posts.
- Category image.
- Nested categories.
- Multi-level category hierarchy.