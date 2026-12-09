# Deploy ke cPanel (Rumahweb) tanpa SSH

Domain: `https://sdn1jatinom.sch.id`. Panduan ini cukup memakai **File Manager**,
**phpMyAdmin**, dan **MultiPHP** di cPanel. Terminal/SSH tidak diperlukan.

## Isi paket

```text
paket/
├── sdn1jatinom-app/     <- aplikasi (di luar web root, berisi .env dan vendor)
└── public_html/         <- satu-satunya folder yang boleh diakses publik
sdn1jatinom.sql          <- database siap import (di luar paket, jangan ikut di-zip)
```

`sdn1jatinom-app` dan `public_html` harus **bersebelahan** di folder akun cPanel
(`/home/<akun>/`). `public_html/index.php` otomatis mencari aplikasi di
`../sdn1jatinom-app`; tidak ada path yang perlu diubah.

> `.env` di `sdn1jatinom-app` memuat kunci aplikasi dan kredensial database.
> Pastikan file tersembunyi ikut ter-zip dan ikut terekstrak.

## 1. Atur PHP di cPanel

1. **MultiPHP Manager**: pilih domain `sdn1jatinom.sch.id`, set PHP **8.3** atau lebih baru.
2. **Select PHP Version / Extensions**: aktifkan `gd`, `mbstring`, `openssl`,
   `pdo_mysql`, `fileinfo`, `curl`, `xml`, `ctype`, `tokenizer`, `bcmath`.
   GD wajib mendukung **WebP**.
3. **MultiPHP INI Editor** (mode Basic atau Editor), set:
   - `upload_max_filesize` = `16M`
   - `post_max_size` = `40M`
   - `memory_limit` = `256M`
   - `max_execution_time` = `120`

   Berkas `public_html/.user.ini` sudah memuat nilai yang sama; jika hosting
   mengabaikannya, nilai di panel inilah yang berlaku.

## 2. Import database (phpMyAdmin)

1. cPanel → **phpMyAdmin** → klik database `sdnk4597_sdn1jatinom` di kolom kiri.
2. Tab **Import** → pilih `sdn1jatinom.sql` → format **SQL** → **Import**.
3. Hasilnya 32 tabel. Jika gagal karena batas ukuran, file ini kecil (sekitar 45 KB),
   sehingga biasanya penyebabnya salah memilih database.

Berkas SQL sudah berisi: struktur semua tabel, riwayat migrasi, profil sekolah dasar,
empat halaman inti berstatus **draft**, dan **satu akun admin sementara** (lihat langkah 5).

## 3. Upload dan ekstrak

1. Zip **isi folder `paket`** (dua folder: `sdn1jatinom-app` dan `public_html`).
   Pakai 7-Zip atau Windows "Kirim ke → Folder terkompresi"; jangan memakai
   `Compress-Archive` PowerShell 5.1 karena memakai garis miring terbalik.
2. cPanel → **File Manager** → buka `/home/<akun>/` (satu tingkat di atas `public_html`).
3. **Upload** zip tersebut, lalu **Extract** di folder yang sama. Jika diminta menimpa
   `public_html`, pilih ya (berkas bawaan hosting seperti `index.html` boleh diganti).
4. Klik **Settings** (kanan atas) → centang **Show Hidden Files (dotfiles)**.
   Pastikan ada: `sdn1jatinom-app/.env`, `public_html/.htaccess`, `public_html/.user.ini`.
5. Hapus file zip setelah selesai.

### Izin folder

Pada **File Manager → Change Permissions**:

| Folder | Izin |
|---|---|
| `sdn1jatinom-app/storage` (rekursif) | 755 (atau 775 bila ada error tulis) |
| `sdn1jatinom-app/bootstrap/cache` | 755 |
| `public_html/media` (dibuat otomatis saat upload gambar pertama) | 755 |

Berkas biasa 644, folder 755.

## 4. Cek situs

Buka berurutan:

- `https://sdn1jatinom.sch.id/` → beranda tampil.
- `https://sdn1jatinom.sch.id/ppdb`, `/pengaduan/kirim`, `/kontak` → terbuka.
- `https://sdn1jatinom.sch.id/admin/login` → halaman login.
- `https://sdn1jatinom.sch.id/.env` dan `/.htaccess` → harus **403/404**, bukan isi file.

Jika muncul **500**: buka `sdn1jatinom-app/storage/logs/laravel-AAAA-BB-CC.log`
di File Manager, baca baris terakhir. Penyebab tersering: versi PHP < 8.3, ekstensi
belum aktif, izin `storage`, atau `.env` tidak terekstrak.

## 5. Login pertama dan amankan akun

1. Masuk di `/admin/login` dengan email `admin@sdn1jatinom.sch.id` dan password
   sementara yang diberikan terpisah (file `KREDENSIAL-ADMIN-SEMENTARA.txt`,
   **jangan ikut di-zip**).
2. Langsung buka **Profil Admin**:
   - ganti **email** dengan email admin sekolah yang aktif,
   - ganti **password** dengan password baru yang kuat,
   - klik **Buat Kode Pemulihan**, lalu cetak dan simpan 8 kode itu di tempat aman.
3. Hapus `KREDENSIAL-ADMIN-SEMENTARA.txt` setelah password diganti.

## 6. Isi konten

Admin → **Pengaturan Situs** (alamat, telepon, email, jam layanan, peta, media sosial),
lalu halaman profil, guru, fasilitas, berita, dan **Periode PPDB**. Daftar
lengkapnya ada di checklist serah terima yang diberikan terpisah kepada sekolah.

## 7. Setelah layanan lain siap

Edit `sdn1jatinom-app/.env` lewat File Manager (Edit):

- **Email (Resend)**: `MAIL_MAILER=smtp`, `MAIL_PASSWORD=<API key>`, dan
  `MAIL_FROM_ADDRESS` pada domain yang sudah diverifikasi di Resend.
- **AI (OpenRouter)**: `OPENROUTER_API_KEY=<kunci>` dan `AI_ENABLED=true`.
- **Retensi data**: isi `RETENTION_PPDB_DAYS`, `RETENTION_COMPLAINT_DAYS`,
  `RETENTION_AI_USAGE_DAYS` hanya setelah kebijakan sekolah disetujui.

Tanpa SSH, cache konfigurasi tidak dipakai, jadi perubahan `.env` langsung berlaku.

## 8. Wajib setelah uji coba berhasil

- **Ganti password database** di cPanel → MySQL Databases, lalu samakan `DB_PASSWORD`
  di `.env` (kredensial awal sempat dibagikan lewat chat).
- Hapus `sdn1jatinom.sql` dari komputer/hosting jika pernah diunggah.
- Pastikan `APP_DEBUG=false` dan `APP_ENV=production` di `.env`.
- Uji unggah foto dari HP asli (foto 3–8 MB harus diterima), PPDB lengkap dengan
  dokumen, dan pengaduan dengan lampiran. Pastikan setelah itu gambar tampil dan
  file dokumen **tidak** bisa dibuka lewat URL publik.

## 9. Cron harian (wajib)

Draf PPDB yang tidak pernah dikirim menyimpan scan Kartu Keluarga dan Akta.
Draf yang lebih tua dari `PPDB_DRAFT_TTL_HOURS` (bawaan 48 jam) dihapus otomatis
beserta berkasnya oleh scheduler Laravel. Di cPanel → **Cron Jobs**, tambahkan:

- Common Settings: **Once Per Day** (atau setiap jam)
- Command (ganti `<akun>` dan path PHP sesuai MultiPHP, misalnya `/usr/local/bin/ea-php83`):

```text
/usr/local/bin/ea-php83 /home/<akun>/sdn1jatinom-app/artisan schedule:run >> /dev/null 2>&1
```

Tanpa cron ini, draf lama tidak pernah terhapus.

## Memperbarui kode (redeploy)

Saat ada versi baru, unggah ulang **tanpa menimpa data server**:

1. Backup dulu (lihat bagian Backup).
2. Siapkan **dua zip berisi isi folder** (tanpa folder induk), tanpa `.env`,
   `vendor` (jika `composer.lock` tidak berubah), `storage`, dan `public_html/media`:
   - `1-isi-public_html.zip` → upload dan Extract **di dalam** `public_html`
   - `2-isi-sdn1jatinom-app.zip` → upload dan Extract **di dalam** `sdn1jatinom-app`

   Periksa kotak tujuan di dialog Extract sebelum menekan tombolnya.
3. **Jangan menghapus `public_html/build` sebelum ekstrak.** Tanpa `build/manifest.json`
   semua halaman error 500 ("Vite manifest not found"). Ekstrak langsung menimpa
   manifest; aset lama berhash boleh tetap ada.
4. Hapus semua `*.php` di `sdn1jatinom-app/storage/framework/views/` agar tampilan baru terbaca.
5. Jika ada migrasi baru, impor SQL migrasi yang disertakan bersama rilis.
6. Cek: buka `/halaman` (harus tampil, bukan 404) dan beberapa halaman utama.

## Backup

Unduh berkala dari cPanel: **Backup** (database) dan folder
`sdn1jatinom-app/storage/app/private` (dokumen PPDB/pengaduan) serta
`public_html/media` (foto). Uji pemulihannya sesekali.

## Jika perlu SSH nanti

```bash
cd ~/sdn1jatinom-app
php artisan deployment:audit --production
php artisan optimize
```

## Masalah umum

| Gejala | Penyebab dan solusi |
|---|---|
| Halaman putih / 500 | Lihat log di `storage/logs`; cek PHP 8.3 dan ekstensi |
| "Your requirements could not be resolved" | PHP domain masih versi lama |
| Gambar tidak tampil | Pastikan `MEDIA_DISK=media` di `.env`; folder `public_html/media` dapat ditulis |
| Unggahan foto ditolak "terlalu besar" | Naikkan `upload_max_filesize`/`post_max_size` di MultiPHP INI Editor |
| Redirect berulang (loop) | Jika memakai proxy/CDN yang menangani HTTPS, set `SECURITY_FORCE_HTTPS=false` |
| Email tidak terkirim | `MAIL_MAILER` masih `log`; lengkapi Resend |
| Lupa password | Halaman "Lupa kata sandi?" → "Pulihkan dengan kode pemulihan" |
