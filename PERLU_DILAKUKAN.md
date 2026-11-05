# Perlu Dilakukan oleh Pemilik Website

Dokumen ini memisahkan pekerjaan yang membutuhkan keputusan, data resmi, akun,
atau akses milik sekolah dari pekerjaan development yang masih akan dikerjakan
oleh AI. Jangan menaruh kata sandi, API key, kredensial database, atau data pribadi
siswa di dokumen ini, Git, tangkapan layar, maupun percakapan.

## Urutan kerja pemilik

Kerjakan bagian ini setelah backlog development pada bagian bawah dinyatakan
selesai dan build terakhir sudah diserahkan.

### 1. Siapkan identitas dan kontak resmi sekolah

Isi melalui menu **Admin > Pengaturan Situs**:

- [ ] Alamat lengkap sekolah.
- [ ] Nomor telepon resmi yang aktif.
- [ ] Email resmi sekolah.
- [ ] Jam pelayanan.
- [ ] Tautan Google Maps biasa.
- [ ] Tautan embed Google Maps.
- [ ] Tautan Facebook resmi, jika ada.
- [ ] Tautan Instagram resmi, jika ada.
- [ ] Tautan YouTube resmi, jika ada.
- [ ] Periksa kembali nama `SD Negeri 1 Jatinom` dan nama ringkas `SDN 1 Jatinom`.

Kondisi lokal saat dokumen dibuat: nama sekolah sudah tersedia, tetapi seluruh
alamat, kontak, jam layanan, peta, dan media sosial masih kosong.

### 2. Verifikasi dan isi konten sekolah

Jangan mempublikasikan informasi yang belum dikonfirmasi oleh pihak sekolah.

- [ ] Profil sekolah.
- [ ] Sejarah sekolah.
- [ ] Visi dan misi resmi.
- [ ] Struktur organisasi terbaru.
- [ ] Nama kepala sekolah dan periode jabatan.
- [ ] Daftar guru dan tenaga kependidikan yang boleh dipublikasikan.
- [ ] Daftar fasilitas beserta kondisi dan foto yang benar.
- [ ] Prestasi yang dapat dibuktikan.
- [ ] Berita awal sekolah.
- [ ] Pengumuman yang masih berlaku.
- [ ] Agenda mendatang.
- [ ] Dokumen publik untuk menu Unduhan.
- [ ] Foto hero dan galeri dengan izin publikasi.
- [ ] Tautan video YouTube resmi.

Empat halaman inti sudah dibuat sebagai **draft**. Database lokal belum memiliki
berita, pengumuman, agenda, guru, fasilitas, prestasi, unduhan, hero, album foto,
atau video. Ini disengaja agar website tidak memuat fakta buatan.

### 3. Tetapkan aturan PPDB

- [ ] Nama dan tahun periode PPDB.
- [ ] Tanggal serta jam buka dan tutup.
- [ ] Persyaratan resmi.
- [ ] Dokumen yang benar-benar wajib.
- [ ] Teks persetujuan dan versi persetujuan.
- [ ] Kontak petugas PPDB.
- [ ] Alur koreksi data jika orang tua salah mengisi.
- [ ] Aturan retensi dan penghapusan data pendaftar.
- [ ] Setelah durasi disetujui, isi `RETENTION_PPDB_DAYS` dan jalankan audit
  `php artisan data:retention` sebelum mempertimbangkan penghapusan.
- [ ] Pastikan keputusan diterima atau ditolak selalu dilakukan manusia.

### 4. Tetapkan aturan pengaduan

- [ ] Petugas yang bertanggung jawab meninjau tiket.
- [ ] Target waktu respons internal.
- [ ] Prosedur penanganan laporan sensitif atau darurat.
- [ ] Aturan siapa yang boleh melihat lampiran.
- [ ] Lama penyimpanan laporan dan lampiran.
- [ ] Setelah durasi disetujui, isi `RETENTION_COMPLAINT_DAYS` dan jalankan audit
  `php artisan data:retention` sebelum mempertimbangkan penghapusan.
- [ ] Prosedur koreksi atau penghapusan data pelapor.
- [ ] Setujui naskah kebijakan privasi sebelum dipublikasikan.

AI hanya boleh memberi analisis awal. AI tidak boleh menyatakan seseorang
bersalah, menentukan sanksi, menutup laporan, atau menghubungi pihak luar.

### 5. Siapkan akun Resend

- [ ] Buat atau pilih akun Resend milik sekolah.
- [ ] Verifikasi domain pengirim.
- [ ] Buat API key khusus website.
- [ ] Tentukan alamat pengirim, misalnya `website@domain-sekolah`.
- [ ] Masukkan API key langsung ke `.env` server sebagai `MAIL_PASSWORD`.
- [ ] Jangan mengirim API key melalui chat dan jangan commit `.env`.
- [ ] Setelah deploy, uji email PPDB dan pengaduan ke alamat yang dikuasai sekolah.
- [ ] Periksa email masuk, folder spam, dan log pengiriman Resend.

Website hanya menggunakan email. Tidak ada integrasi WhatsApp API.

### 6. Siapkan hosting dan domain produksi

- [ ] Domain resmi dan HTTPS aktif.
- [ ] PHP 8.3 atau lebih baru.
- [ ] MySQL atau MariaDB beserta kredensial khusus aplikasi.
- [ ] Ekstensi GD dengan dukungan JPEG, PNG, dan WebP.
- [ ] `public_html` menjadi satu-satunya web root publik.
- [ ] Folder `storage` dan `bootstrap/cache` dapat ditulis.
- [ ] Atur `upload_max_filesize` dan `post_max_size` sesuai kebutuhan unggahan.
- [ ] Pastikan dokumen PPDB dan lampiran pengaduan berada di luar `public_html`.
- [ ] Isi `.env` server berdasarkan `.env.production.example`.
- [ ] Jalankan `php artisan deployment:audit --production` sampai tidak ada kegagalan.
- [ ] Tambahkan Cron Job harian `artisan schedule:run` di cPanel agar draf PPDB
  terbengkalai (berisi KK dan akta) terhapus otomatis. Lihat
  `docs/40-cpanel-rumahweb-deploy.md` bagian 9.
- [ ] Arahkan `www.sdn1jatinom.sch.id` ke `https://sdn1jatinom.sch.id` (cPanel →
  Domains → Redirects, 301) agar tidak ada dua alamat situs.

### 7. Siapkan OpenRouter produksi

- [ ] Gunakan API key OpenRouter khusus website.
- [ ] Simpan API key hanya di `.env` server.
- [ ] Periksa bahwa model yang dipilih masih tersedia sebelum peluncuran.
- [ ] Tentukan batas penggunaan atau anggaran akun.
- [ ] Uji chatbot sekolah, PPDB, pengaduan, pencarian, dan asisten konten.
- [ ] Uji juga fallback ketika OpenRouter sengaja dinonaktifkan.

**Status 3 November 2026:** `.env` server belum berisi `OPENROUTER_API_KEY`, sehingga
semua fitur AI berjalan dalam mode cadangan ("Kesalahan Konfigurasi"). Langkah aktivasi:

1. Daftar/masuk di openrouter.ai, isi saldo (Credits), lalu buat API key khusus website.
2. Edit `sdn1jatinom-app/.env` di File Manager:

   ```text
   AI_ENABLED=true
   OPENROUTER_API_KEY=<kunci dari OpenRouter>
   OPENROUTER_MODEL=deepseek/deepseek-v4.1-flash-1017
   OPENROUTER_FALLBACK_MODEL=
   AI_MODEL_CHATBOT=deepseek/deepseek-v4.1-flash-1017
   AI_MODEL_CONTENT=deepseek/deepseek-v4.1-flash-1017
   AI_MODEL_SEARCH=deepseek/deepseek-v4.1-flash-1017
   AI_MODEL_PPDB=deepseek/deepseek-v4.1-flash-1017
   AI_MODEL_COMPLAINT=deepseek/deepseek-v4.1-flash-1017
   AI_DAILY_REQUEST_LIMIT=2000
   AI_REASONING_ENABLED=false
   ```

3. Admin → **Audit Penggunaan AI** → klik **Tes Koneksi AI**. Harus "Koneksi AI berhasil".
4. Uji chatbot: tanya "fasilitas apa saja?". Respons tidak boleh berisi kode fallback.
5. Pantau status di kartu **Status AI** pada dasbor admin.

`deepseek/deepseek-v4.1-flash-1017` dipilih pemilik pada 5 November 2026 dan lulus audit
langsung (fasilitas, pertanyaan lanjutan, uji halusinasi, prompt injection, data pribadi,
pencarian, PPDB, pengaduan, asisten konten). Tarif saat itu: $0,15 per sejuta token input
dan $0,60 per sejuta token output. `AI_DAILY_REQUEST_LIMIT` membatasi biaya harian;
setelah batas tercapai pengunjung tetap mendapat jawaban dari database. Model `:free`
dibatasi kuota dan tidak cocok untuk data PPDB/pengaduan. Harga dan ketersediaan model
dapat berubah; periksa di openrouter.ai/models sebelum mengganti.

- [ ] Untuk chatbot PPDB dan pengaduan, pilih model **berbayar** dengan kebijakan
  tanpa pencatatan/pelatihan data (isi `AI_MODEL_PPDB` dan `AI_MODEL_COMPLAINT`).
  Endpoint gratis umumnya mensyaratkan izin pencatatan prompt oleh penyedia.
  `deployment:audit` akan memberi peringatan selama model `:free` masih dipakai.

### 8. Amankan akun admin

- [ ] Gunakan email admin yang dikuasai sekolah.
- [ ] Gunakan kata sandi unik dan simpan di password manager.
- [ ] Jangan menggunakan `admin`, `admin123`, `password`, atau kredensial contoh.
- [ ] Catat prosedur pergantian admin ketika petugas sekolah berubah.
- [ ] Setelah deploy, uji login, logout, penggantian kata sandi, dan pemulihan akun.
- [ ] Jangan menjalankan `migrate:fresh` atau menghapus volume database produksi.

### 9. Tetapkan backup dan pemulihan

- [ ] Aktifkan backup database dari panel hosting.
- [ ] Backup folder private storage dan media publik.
- [ ] Tentukan jadwal backup harian atau mingguan.
- [ ] Tentukan lama penyimpanan backup.
- [ ] Simpan salinan di lokasi berbeda dari hosting utama.
- [ ] Lakukan satu uji pemulihan sebelum website diumumkan.
- [ ] Catat siapa yang memiliki akses ke backup data siswa dan pengaduan.

Mekanisme retensi tidak aktif selama durasi di atas kosong. Penghapusan hanya
boleh dilakukan setelah backup terverifikasi dengan perintah eksplisit yang
didokumentasikan di `docs/38-production-operations.md`.

### 10. Lakukan penerimaan akhir di domain produksi

- [ ] Periksa tampilan ponsel, tablet, dan desktop.
- [ ] Uji navigasi keyboard, fokus, zoom, label formulir, dan kontras.
- [ ] Uji seluruh formulir dengan data uji, bukan data siswa sebenarnya.
- [ ] Uji unggah dan unduh file privat dengan admin serta pengguna tanpa login.
- [ ] Uji tracking PPDB dan pengaduan menggunakan nomor dan kode yang benar/salah.
- [ ] Uji hasil cetak PPDB pada kertas A4.
- [ ] Periksa halaman 404, 419, 429, 500, dan mode pemeliharaan.
- [ ] Periksa judul halaman, favicon, hasil berbagi tautan, robots, dan sitemap.
- [ ] Hapus seluruh data uji sebelum website diumumkan.
- [ ] Berikan persetujuan akhir untuk publikasi.

## Backlog development yang masih menjadi tugas AI

Pemilik website tidak perlu mengerjakan kode untuk bagian ini.

### Wajib sebelum produksi

- [x] Tambahkan layar admin untuk meninjau `ai_usage_logs`, termasuk filter,
  status, model, token, latensi, dan error tanpa menampilkan data sensitif.
- [x] Tambahkan security headers yang kompatibel dengan halaman publik, admin,
  YouTube privacy embed, Vite, dan HTTPS shared hosting.
- [x] Tambahkan halaman error berbahasa Indonesia untuk 404, 419, 429, 500,
  dan 503 tanpa membocorkan detail aplikasi.
- [x] Tambahkan pengelolaan akun admin untuk mengganti nama, email, dan kata
  sandi dengan verifikasi kata sandi saat ini.
- [x] Tentukan serta implementasikan jalur pemulihan akun admin yang aman melalui
  Resend atau prosedur CLI yang terdokumentasi.
- [x] Tambahkan `sitemap.xml`, robots produksi, dan canonical/`noindex` audit.
- [x] Ganti `public_html/favicon.ico` yang masih berukuran 0 byte dengan favicon
  valid yang berasal dari logo resmi.
- [x] Tambahkan halaman kebijakan privasi dan mekanisme retensi data setelah
  durasinya disetujui sekolah.
- [x] Tambahkan checklist backup, restore, deploy, rollback, dan incident response
  yang dapat dijalankan di shared hosting.
- [x] Jalankan browser end-to-end terakhir untuk seluruh alur publik dan admin.
  Hasil dan batas pengujian tanpa data fiktif dicatat di
  `docs/39-final-browser-e2e.md`.

### Fitur lanjutan setelah release readiness bersih

- [x] Pengisian draft PPDB terpandu lewat chat dengan validasi backend dan
  konfirmasi eksplisit sebelum final submit.
- [x] Pengisian draft pengaduan terpandu lewat chat, termasuk pilihan anonim,
  dengan konfirmasi eksplisit.
- [ ] Analisis awal pengaduan oleh AI yang tersimpan terpisah dan selalu diberi
  label wajib verifikasi manusia.
- [ ] Eksperimen OCR hanya jika dapat menjaga dokumen siswa tetap privat dan
  tetap kompatibel dengan shared hosting; dokumen privat tidak boleh dikirim ke
  model eksternal tanpa dasar dan persetujuan yang jelas.
- [ ] Voice chatbot sebagai progressive enhancement dengan fallback teks penuh.
- [ ] Evaluasi kualitas AI berbasis skenario nyata dan laporan untuk kebutuhan
  skripsi.

Tidak akan dibuat integrasi WhatsApp, keputusan penerimaan oleh AI, direct AI
database writes, atau fitur yang memerlukan permanent queue worker.

## Kriteria siap diserahkan kepada pemilik

Development dapat dianggap bersih ketika:

- [x] Seluruh backlog wajib sebelum produksi di atas selesai.
- [x] Test otomatis, Pint, build, serta audit dependency lulus.
- [ ] `deployment:audit --production` lulus pada hosting sebenarnya.
- [x] Tidak ada masalah kritis atau penting yang belum dicatat.
- [ ] Fitur lanjutan yang disepakati selesai atau secara eksplisit ditunda.
- [x] Dokumen deployment dan operasional sesuai implementasi terakhir.
