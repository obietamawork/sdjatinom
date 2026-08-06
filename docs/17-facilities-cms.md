# Facilities CMS

## Tujuan

Modul Facilities CMS menyediakan CRUD untuk informasi sarana dan prasarana publik sekolah. Contoh penggunaan:

- Ruang kelas.
- Perpustakaan.
- Laboratorium.
- Ruang kantor.
- UKS.
- Toilet.
- Lapangan.
- Tempat ibadah.
- Kantin.
- Parkir.
- Fasilitas lainnya.

Modul ini bukan sistem inventaris. Tidak menyimpan nomor aset, harga, sumber dana, vendor, dokumen kepemilikan, riwayat pemeliharaan, atau stok barang.

Tidak ada foto atau upload file hingga Phase 3.

## Struktur Data

Tabel `facilities`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, auto-increment | Primary key |
| `name` | string(255), required | Nama fasilitas |
| `slug` | string(255), unique, required | Slug untuk URL publik |
| `type` | string, required | FacilityType enum |
| `summary` | string(500), nullable | Ringkasan fasilitas |
| `description` | text, nullable | Deskripsi fasilitas |
| `location` | string(255), nullable | Lokasi fasilitas |
| `quantity` | unsigned int, nullable, max 9999 | Jumlah unit |
| `condition` | string, required | FacilityCondition enum |
| `is_active` | boolean, default true | Status aktif |
| `is_public` | boolean, default true | Status tampil publik |
| `sort_order` | unsigned int, default 0 | Urutan tampil |
| `created_at` | timestamp | Laravel timestamp |
| `updated_at` | timestamp | Laravel timestamp |

Index: `type`, `condition`, `is_active`, `is_public`, `sort_order`.

## Enum FacilityType

| Value | Label |
|---|---|
| `classroom` | Ruang Kelas |
| `library` | Perpustakaan |
| `laboratory` | Laboratorium |
| `office` | Ruang Kantor |
| `health` | UKS / Kesehatan |
| `sanitation` | Sanitasi / Toilet |
| `sports` | Olahraga / Lapangan |
| `worship` | Tempat Ibadah |
| `canteen` | Kantin |
| `parking` | Parkir |
| `other` | Lainnya |

## Enum FacilityCondition

| Value | Label |
|---|---|
| `good` | Baik |
| `fair` | Cukup |
| `needs_attention` | Perlu Perhatian |

## Status Aktif dan Status Publik

- `is_active`: Menunjukkan apakah fasilitas masih tersedia.
- `is_public`: Menunjukkan apakah fasilitas boleh ditampilkan pada website publik.

Fasilitas hanya dapat dilihat publik jika:

```
is_active = true
is_public = true
```

## Slug

Aturan slug:

- Dibuat otomatis dari nama jika slug dikosongkan.
- Format: huruf kecil dan tanda hubung (`lowercase-and-dash`).
- Harus unik (validasi update mengabaikan record yang sedang diedit).
- Admin boleh mengubah slug.
- Perubahan nama tidak mengubah slug secara otomatis.
- Konflik slug diberi suffix numerik.
- Tidak boleh menghasilkan slug kosong.

Slug terlarang: `admin`, `login`, `logout`, `halaman`, `berita`, `kategori`, `pengumuman`, `agenda`, `guru`, `staf`, `guru-dan-staf`, `fasilitas`, `prestasi`, `unduhan`, `up`, `storage`.

## Route Admin

Semua route admin menggunakan prefix `/admin` dan middleware `auth`.

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/admin/facilities` | `admin.facilities.index` | `FacilityController@index` |
| GET | `/admin/facilities/create` | `admin.facilities.create` | `FacilityController@create` |
| POST | `/admin/facilities` | `admin.facilities.store` | `FacilityController@store` |
| GET | `/admin/facilities/{facility}/edit` | `admin.facilities.edit` | `FacilityController@edit` |
| PUT/PATCH | `/admin/facilities/{facility}` | `admin.facilities.update` | `FacilityController@update` |
| DELETE | `/admin/facilities/{facility}` | `admin.facilities.destroy` | `FacilityController@destroy` |

Tidak ada route `admin.facilities.show`.

## Route Publik

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/fasilitas` | `facilities.index` | `PublicFacilityController@index` |
| GET | `/fasilitas/{facility:slug}` | `facilities.show` | `PublicFacilityController@show` |

## Search, Filter, Ordering, dan Pagination

### Admin

- Search berdasarkan nama, slug, lokasi, atau ringkasan.
- Filter jenis (FacilityType).
- Filter kondisi (FacilityCondition).
- Filter aktif: Semua, Aktif, Nonaktif.
- Filter publik: Semua, Ditampilkan, Disembunyikan.
- Pagination 15 per halaman.
- Query string tetap saat pagination.
- Ordering: `updated_at DESC`.

### Publik

- Hanya menampilkan fasilitas dengan `is_active = true` dan `is_public = true`.
- Filter publik melalui query parameter `type` dan `condition`.
- Ordering publik: `sort_order ASC`, `name ASC`, `id ASC`.
- Pagination 12 per halaman.

## Rendering Deskripsi Aman

Deskripsi di-render dengan:

```blade
{!! nl2br(e($facility->description)) !!}
```

Pola ini meng-escape konten terlebih dahulu (`e()`) lalu mengonversi baris baru menjadi `<br>`. Tidak ada raw HTML dari input admin.

## Cara Menjalankan Test

```bash
# Hanya test Facility
docker compose exec -T app php artisan test --filter=FacilityTest

# Seluruh test suite
docker compose exec -T app php artisan test
```

## Hal yang Sengaja Belum Didukung

- Upload gambar atau foto (Phase 3).
- Nomor aset, harga, sumber dana, vendor.
- Dokumen kepemilikan.
- Riwayat pemeliharaan.
- Stok barang.
- Rich-text editor.
- Soft delete / trash.
- Kategori fasilitas terpisah.
- Multiple location.
- Export/import data.