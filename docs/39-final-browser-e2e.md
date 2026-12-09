# Final Browser End-to-End Review

Tanggal pemeriksaan terakhir: 1 September 2026.

## Ruang lingkup

Pemeriksaan dilakukan pada aplikasi lokal di `http://localhost:8080` tanpa
menambahkan konten sekolah, pendaftar PPDB, atau tiket pengaduan fiktif.
Alur yang membutuhkan penyimpanan data positif tetap ditutup oleh feature test;
browser dipakai untuk memeriksa halaman, navigasi, formulir, autentikasi, dan
respons kegagalan aman yang dapat diuji tanpa mengotori database development.

## Hasil publik

- 19 halaman publik utama, formulir, pencarian, PPDB, pengaduan, dan tracking
  terbuka dengan judul serta heading yang benar.
- Pasangan nomor dan kode tracking PPDB yang salah ditolak dengan pesan umum
  tanpa membocorkan data pendaftar.
- Pasangan nomor dan kode tracking pengaduan yang salah ditolak dengan pesan
  umum tanpa membocorkan isi laporan atau identitas pelapor.
- Alur pengaduan terpandu dijalankan sampai layar review lalu dibatalkan;
  sistem menegaskan bahwa tidak ada tiket yang dibuat.
- Chatbot global menampilkan tiga tombol tool percakapan dan nol tautan menu.
  Intent alami `Saya ingin melaporkan masalah sekolah` berpindah ke tool
  Pengaduan, menampilkan pertanyaan pertama, lalu dapat dibatalkan tanpa membuat
  tiket. Tool PPDB juga dimulai dan dibatalkan tanpa membuat draft.
- Halaman hanya memuat satu chatbot global; widget fondasi lama tidak lagi
  dirender dan konsol browser tetap tanpa error JavaScript.
- Halaman 404 menampilkan pesan Bahasa Indonesia dan tidak menampilkan stack
  trace atau detail aplikasi.
- `sitemap.xml` dan `robots.txt` masing-masing merespons HTTP 200 dengan tipe
  konten yang benar.

## Hasil admin

- Login diuji dengan akun audit sementara berkredensial kuat.
- 33 halaman utama admin, daftar, formulir pembuatan, PPDB, pengaduan, audit AI,
  profil, dan pengaturan terbuka tanpa exception.
- Logout berhasil dan akses ulang ke halaman terlindungi diarahkan ke halaman
  login.
- Akun audit sementara langsung dihapus setelah pemeriksaan dan jumlah akun
  dengan email audit dikonfirmasi kembali menjadi nol.
- Tidak ada formulir konten, PPDB, pengaduan, profil, atau pengaturan yang
  disimpan selama pemeriksaan browser.

## Perbaikan dari audit

Respons awal masih memuat header `X-Powered-By: PHP/8.3.32`. Konfigurasi
`expose_php=Off` kemudian ditambahkan untuk image Docker dan shared hosting,
file `.user.ini` dilindungi oleh Apache, middleware menghapus header sebagai
lapisan tambahan, dan `deployment:audit` kini memeriksa konfigurasi tersebut.
Pemeriksaan HTTP sesudah rebuild memastikan `X-Powered-By` sudah tidak ada dan
akses langsung ke `.user.ini` ditolak dengan HTTP 403.

## Verifikasi otomatis pendamping

- Full regression terbaru: 1.082 test, 2.865 assertion lulus.
- Release readiness dan deployment audit setelah hardening: 10 test,
  40 assertion lulus.
- Pint untuk file hardening: lulus.
- Build image Docker: lulus.
- Composer audit dan npm audit: tidak ada advisori keamanan tersisa. Lockfile
  frontend diperbarui ke `nanoid` 3.3.18 dan `postcss` 8.5.26.
- Audit deployment lokal: tidak ada kegagalan; peringatan yang tersisa hanya
  nilai produksi yang memang harus diisi oleh pemilik/hosting.

## Verifikasi produksi yang tetap wajib

Pemeriksaan lokal tidak menggantikan acceptance test pada domain dan hosting
sebenarnya. Pemilik tetap harus menjalankan checklist serah terima (diberikan
terpisah kepada sekolah), khususnya HTTPS, Resend, retensi data, backup/restore,
izin file privat, perangkat nyata, dan `deployment:audit --production`.
