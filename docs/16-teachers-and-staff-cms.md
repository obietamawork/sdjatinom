# Teachers and Staff CMS

## Tujuan

Modul Teachers and Staff CMS menyediakan CRUD untuk profil guru dan tenaga kependidikan yang boleh ditampilkan pada website publik sekolah.

Contoh penggunaan:

- Profil guru kelas.
- Profil guru mata pelajaran.
- Profil kepala sekolah.
- Profil tenaga administrasi.
- Profil tenaga perpustakaan.
- Profil tenaga kependidikan lainnya.

## Batas Data Publik

Modul ini hanya menyimpan informasi profesional yang wajar untuk website publik sekolah. Data yang disimpan terbatas pada:

- Nama.
- Jenis personel (guru atau tenaga kependidikan).
- Jabatan.
- Mata pelajaran atau bidang tugas.
- Pendidikan terakhir.
- Deskripsi singkat profesional.
- Status aktif.
- Status tampil publik.
- Urutan tampil.

### Data Sensitif yang Dilarang

Field berikut **tidak boleh** ada dalam skema, form, atau penyimpanan:

- NIK.
- Nomor Kartu Keluarga.
- NIP.
- NIY.
- Nomor rekening.
- Alamat rumah.
- Nomor telepon pribadi.
- WhatsApp pribadi.
- Email pribadi.
- Tanggal lahir.
- Tempat lahir.
- Status pernikahan.
- Nama pasangan atau keluarga.
- Dokumen identitas.
- Data gaji.
- Data kesehatan.
- Password.
- Koordinat rumah.
- Informasi pribadi lain yang tidak dibutuhkan untuk website publik.

Tidak ada foto profil pada modul ini. Foto akan dikerjakan pada Phase 3 melalui media service yang aman.

## Struktur Data

Tabel `staff_members`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, auto-increment | Primary key |
| `name` | string(255), required | Nama lengkap |
| `slug` | string(255), unique, required | Slug untuk URL publik |
| `type` | string(20), required | `teacher` atau `staff` |
| `position` | string(255), required | Jabatan |
| `subject_or_duty` | string(255), nullable | Mata pelajaran atau bidang tugas |
| `education` | string(255), nullable | Pendidikan terakhir |
| `bio` | text, nullable | Deskripsi singkat profesional |
| `is_active` | boolean, default true | Status aktif bekerja |
| `is_public` | boolean, default true | Status tampil publik |
| `sort_order` | unsigned int, default 0 | Urutan tampil |
| `created_at` | timestamp | Laravel timestamp |
| `updated_at` | timestamp | Laravel timestamp |

Index: `type`, `is_active`, `is_public`, `sort_order`.

## Jenis Teacher/Staff

Enum `StaffMemberType`:

| Value | Label |
|---|---|
| `teacher` | Guru |
| `staff` | Tenaga Kependidikan |

## Status Aktif dan Status Publik

- `is_active`: Menunjukkan apakah personel masih aktif bekerja di sekolah.
- `is_public`: Menunjukkan apakah profil boleh ditampilkan pada website publik.

Profil hanya dapat dilihat publik jika:

```
is_active = true
is_public = true
```

Perilaku:

- Profil nonaktif tetap tersimpan di CMS.
- Profil nonaktif tidak tampil publik.
- Profil yang tidak diizinkan tampil publik tidak muncul di daftar atau detail publik.
- Admin tetap dapat melihat dan mengedit semua profil.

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
| GET | `/admin/staff-members` | `admin.staff-members.index` | `StaffMemberController@index` |
| GET | `/admin/staff-members/create` | `admin.staff-members.create` | `StaffMemberController@create` |
| POST | `/admin/staff-members` | `admin.staff-members.store` | `StaffMemberController@store` |
| GET | `/admin/staff-members/{staff_member}/edit` | `admin.staff-members.edit` | `StaffMemberController@edit` |
| PUT/PATCH | `/admin/staff-members/{staff_member}` | `admin.staff-members.update` | `StaffMemberController@update` |
| DELETE | `/admin/staff-members/{staff_member}` | `admin.staff-members.destroy` | `StaffMemberController@destroy` |

Tidak ada route `admin.staff-members.show`.

## Route Publik

| Metode | URL | Nama Route | Controller |
|---|---|---|---|
| GET | `/guru-dan-staf` | `staff-members.index` | `PublicStaffMemberController@index` |
| GET | `/guru-dan-staf/{staffMember:slug}` | `staff-members.show` | `PublicStaffMemberController@show` |

## Search, Filter, Ordering, dan Pagination

### Admin

- Search berdasarkan nama, slug, jabatan, atau bidang tugas.
- Filter jenis: Semua, Guru, Tenaga Kependidikan.
- Filter aktif: Semua, Aktif, Nonaktif.
- Filter publik: Semua, Ditampilkan, Disembunyikan.
- Pagination 15 per halaman.
- Query string tetap saat pagination.
- Ordering: `updated_at DESC`.

### Publik

- Hanya menampilkan profil dengan `is_active = true` dan `is_public = true`.
- Filter publik melalui query parameter `type` (`teacher` atau `staff`).
- Ordering publik: `sort_order ASC`, `name ASC`, `id ASC`.
- Pagination 20 per halaman saat filter aktif.
- Tanpa filter, dua query terpisah digunakan (tanpa pagination) karena jumlah personel SD umumnya kecil.

## Rendering Bio Aman

Bio di-render dengan:

```blade
{!! nl2br(e($staffMember->bio)) !!}
```

Pola ini meng-escape konten terlebih dahulu (`e()`) lalu mengonversi baris baru menjadi `<br>`. Tidak ada raw HTML dari input admin.

## Tidak Adanya Foto Sampai Phase 3

Pada modul ini tidak ada upload atau penyimpanan foto profil. Card publik menggunakan teks saja tanpa placeholder gambar, avatar stok, atau inisial besar. Foto akan ditambahkan pada Phase 3 melalui media service.

## Cara Menjalankan Test

```bash
# Hanya test StaffMember
docker compose exec -T app php artisan test --filter=StaffMember

# Regression test
docker compose exec -T app php artisan test --filter=StaffMemberRegressionTest

# Seluruh test suite
docker compose exec -T app php artisan test
```

## Hal yang Sengaja Belum Didukung

- Upload foto profil (Phase 3).
- Foto placeholder atau avatar.
- Histori mutasi jabatan.
- Multi-admin roles.
- Export data.
- Import data.
- Soft delete / trash.
- Kategori jabatan terpisah.
- Mata pelajaran terpisah.
- Tabel relasi personel.
- Integrasi Dapodik.
- Data kontak pribadi.
- Data identitas pribadi.
- Rich-text editor untuk bio.
- Server-side PDF.
- Queue worker.
