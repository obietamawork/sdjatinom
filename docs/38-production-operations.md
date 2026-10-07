# Production Operations Runbook

Runbook ini ditujukan untuk shared hosting Apache dengan hanya `public_html/`
sebagai web root. Nilai rahasia dan data sekolah tidak boleh ditulis ke dokumen
atau repository.

## Sebelum deployment

- Pastikan backup database, `storage/app/private`, dan media publik terakhir dapat
  dibuka.
- Catat versi commit/release yang sedang aktif agar rollback dapat dilakukan.
- Salin `.env.production.example` menjadi `.env` di luar `public_html`, lalu isi
  domain, database, Resend, OpenRouter, dan durasi retensi yang telah disetujui.
- Pastikan `APP_ENV=production`, `APP_DEBUG=false`, `SECURITY_FORCE_HTTPS=true`,
  dan `QUEUE_CONNECTION=sync`.
- Jalankan `composer audit` dan `npm audit --omit=dev` pada sumber yang akan dirilis.

## Deployment

1. Aktifkan mode pemeliharaan: `php artisan down --retry=60`.
2. Unggah kode aplikasi. Jangan menaruh `.env`, source, vendor backup, dokumen
   PPDB, atau lampiran pengaduan di dalam `public_html`.
3. Instal dependency produksi: `composer install --no-dev --prefer-dist --optimize-autoloader`.
4. Bangun aset sebelum upload atau pada mesin build: `npm ci` lalu `npm run build`.
   Node.js tidak diperlukan saat website berjalan.
5. Bersihkan cache lama: `php artisan optimize:clear`.
6. Jalankan migrasi: `php artisan migrate --force`.
7. Jalankan `php artisan school:initialize-baseline`. Command ini idempotent dan
   tidak mengisi fakta sekolah yang belum diverifikasi.
8. Buat cache produksi: `php artisan optimize`.
9. Jalankan `php artisan deployment:audit --production` sampai tidak ada kegagalan.
10. Nonaktifkan mode pemeliharaan: `php artisan up`.
11. Jalankan smoke test publik, admin, PPDB, pengaduan, email, dan AI/fallback.

## Backup

Backup harus mencakup tiga bagian yang konsisten:

- Dump MySQL/MariaDB.
- Seluruh `storage/app/private`, termasuk dokumen PPDB, lampiran pengaduan, dan
  dokumen unduhan.
- Media publik hasil optimasi dan file `.env` yang disimpan terenkripsi secara
  terpisah dengan akses terbatas.

Jangan menganggap backup berhasil hanya karena job selesai. Secara berkala,
unduh salinan ke lokasi berbeda, verifikasi checksum/ukuran, lalu lakukan uji
restore pada database dan direktori nonproduksi. Jadwal dan lama retensi backup
ditetapkan pemilik sesuai kebijakan sekolah.

## Restore

1. Aktifkan mode pemeliharaan dan buat salinan kondisi rusak untuk investigasi.
2. Siapkan database kosong serta direktori storage kosong di lingkungan pemulihan.
3. Pulihkan dump database dan file private/media dari timestamp backup yang sama.
4. Pulihkan `.env` secara aman, lalu jalankan `php artisan optimize:clear` dan
   `php artisan optimize`.
5. Jalankan `php artisan deployment:audit --production`.
6. Uji login admin, satu file privat, tracking PPDB/pengaduan, email, dan fallback AI.
7. Buka kembali layanan hanya setelah hasil diverifikasi oleh petugas.

## Rollback aplikasi

- Rollback kode ke release terakhir yang tercatat, bukan ke folder kerja acak.
- Jangan menjalankan `migrate:rollback` sebelum migration yang terlibat diperiksa.
  Migration yang menghapus kolom atau tabel dapat menghilangkan data.
- Jika release baru mengubah skema secara tidak kompatibel, pulihkan database dan
  storage dari backup pra-deployment yang sama.
- Setelah rollback, jalankan `composer install --no-dev`, `php artisan optimize:clear`,
  `php artisan optimize`, audit produksi, dan smoke test sebelum `php artisan up`.

## Retensi data

Durasi tidak memiliki nilai bawaan agar website tidak mengarang kebijakan sekolah.
Setelah durasi PPDB, pengaduan, dan log AI disetujui, isi:

```env
RETENTION_PPDB_DAYS=
RETENTION_COMPLAINT_DAYS=
RETENTION_AI_USAGE_DAYS=
```

Tinjau kandidat tanpa menghapus:

```bash
php artisan data:retention
```

Hanya data berstatus terminal yang menjadi kandidat. Setelah backup diverifikasi,
penghapusan permanen dijalankan manual dengan:

```bash
php artisan data:retention --execute --confirm=HAPUS-PERMANEN
```

Command juga menghapus dokumen PPDB dan lampiran pengaduan privat terkait. Jangan
menjadwalkan mode `--execute` sebelum kebijakan, backup, serta penanggung jawab
operasional disetujui.

## Respons insiden

1. Aktifkan mode pemeliharaan bila kerahasiaan, integritas, atau ketersediaan data
   berisiko.
2. Jangan menghapus log atau bukti. Catat waktu, gejala, akun terdampak, perubahan
   terakhir, dan pihak yang menangani tanpa menyalin data sensitif ke kanal publik.
3. Cabut dan rotasi kredensial yang mungkin bocor: hosting, database, admin,
   Resend, OpenRouter, dan application key sesuai dampak. Rotasi `APP_KEY` harus
   direncanakan karena dapat membuat data terenkripsi lama tidak terbaca.
4. Pulihkan dari backup terverifikasi bila integritas data tidak dapat dijamin.
5. Uji seluruh jalur yang terdampak dan dokumentasikan akar masalah serta tindakan
   pencegahan sebelum membuka layanan.
6. Pemilik sekolah menentukan kewajiban komunikasi kepada pihak terdampak sesuai
   kebijakan dan ketentuan yang berlaku.

## Smoke test setelah perubahan

- Homepage, navigasi mobile, favicon, robots, sitemap, dan halaman error.
- Login/logout, profil admin, lupa kata sandi, dan audit penggunaan AI.
- CRUD CMS tanpa mempublikasikan konten yang belum diverifikasi.
- PPDB lengkap, file privat, tracking, perubahan status, cetak, dan email.
- Pengaduan anonim/beridentitas, file privat, tracking, tindak lanjut, dan email.
- Chatbot sekolah, fondasi chatbot PPDB/pengaduan, rate limit, serta fallback saat
  OpenRouter dinonaktifkan.

