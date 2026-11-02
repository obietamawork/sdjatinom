# Admin Dashboard

## Tujuan

Dashboard adalah ringkasan operasional untuk satu admin. Dashboard bukan halaman analitik canggih. Semua angka berasal dari database aktual.

## Dashboard Controller

`App\Http\Controllers\Admin\DashboardController` menggantikan placeholder dashboard.

Route: `admin.dashboard` (GET `/admin`).

Hanya dapat dibuka admin authenticated.

## Dashboard Service

`App\Services\Dashboard\DashboardService` menyediakan data statistik.

### Perlu Ditindaklanjuti

Baris pertama dasbor. Setiap kartu menautkan ke daftar yang sudah difilter.

| Card | Sumber |
|---|---|
| Pengaduan baru | `ComplaintTicket` status `new` |
| Pengaduan diproses | `ComplaintTicket` status `verified` atau `in_progress` |
| Pendaftar PPDB baru | `PpdbApplicant` status `submitted` |
| PPDB dalam peninjauan | `PpdbApplicant` status `under_review`, `needs_revision`, atau `verified` |

Sumber: `DashboardService::getServiceQueue()`.

### Ringkasan Cards

| Card | Sumber |
|---|---|
| Halaman | `Page::count()` |
| Berita | `Post::count()` |
| Kategori | `Category::count()` |
| Pengumuman | `Announcement::count()` |
| Agenda | `Agenda::count()` |
| Guru/Staf | `StaffMember::count()` |
| Fasilitas | `Facility::count()` |
| Prestasi | `Achievement::count()` |
| Unduhan | `Download::count()` |

### Statistik Detail

| Statistik | Query |
|---|---|
| Published posts | `Post::published()` count |
| Draft posts | `Post::where('status', 'draft')` count |
| Active announcements | Announcements currently visible |
| Upcoming agendas | Published agendas with future starts_at |
| Public staff | `StaffMember::where('is_active', true)->where('is_public', true)` count |
| Public facilities | `Facility::where('is_active', true)->where('is_public', true)` count |
| Published achievements | `Achievement::published()` count |
| Published downloads | `Download::published()` count |

### Panel Lists

- **Agenda terdekat**: maksimal 5, diurutkan mulai terdekat, link edit.
- **Pengumuman aktif**: maksimal 5, pinned terlebih dahulu, link edit.
- **Berita terbaru**: maksimal 5, dengan kategori, status, author, link edit.

### Quick Actions

Link ke create route setiap modul dan pengaturan situs.

## Performance

- Tidak ada N+1.
- Eager load relasi category dan author untuk posts.
- Batas list 5.
- Query count di database.
- Tidak ada query di Blade.
- Jumlah query wajar.

## Cara Menjalankan Test

```bash
# Hanya test Dashboard
docker compose exec -T app php artisan test --filter=DashboardTest

# Seluruh test suite
docker compose exec -T app php artisan test
```

## Hal yang Sengaja Tidak Ada

- Grafik palsu.
- Chart.js.
- Statistik pengunjung.
- Google Analytics.
- Aktivitas pengguna palsu.
- AI widget.
- Queue monitor.
- Server monitor.
- Role-based dashboard.
- Notifikasi real-time.