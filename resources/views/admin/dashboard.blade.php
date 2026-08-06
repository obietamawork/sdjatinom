@extends('layouts.admin')

@section('title', 'Dasbor — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Selamat datang, {{ Auth::user()->name }}</h1>
            <p class="text-muted small mb-0">
                {{ $siteSettings->school_name ?? config('app.name', 'SD Negeri 1 Jatinom') }}
                @if ($siteSettings->tagline)
                    — {{ $siteSettings->tagline }}
                @endif
            </p>
            @if (Auth::user()->last_login_at)
                <p class="text-muted small mb-0 mt-1">
                    Terakhir masuk: {{ Auth::user()->last_login_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm') }} WIB
                </p>
            @else
                <p class="text-muted small mb-0 mt-1">Ini adalah masuk pertama Anda.</p>
            @endif
        </div>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-sign-out-alt me-1" aria-hidden="true"></i>
                Keluar
            </button>
        </form>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <p class="fs-4 fw-bold mb-0 text-primary">{{ $stats['totalPages'] }}</p>
                    <p class="small text-muted mb-0">Halaman</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <p class="fs-4 fw-bold mb-0 text-primary">{{ $stats['totalPosts'] }}</p>
                    <p class="small text-muted mb-0">Berita</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <p class="fs-4 fw-bold mb-0 text-primary">{{ $stats['totalCategories'] }}</p>
                    <p class="small text-muted mb-0">Kategori</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <p class="fs-4 fw-bold mb-0 text-primary">{{ $stats['totalAnnouncements'] }}</p>
                    <p class="small text-muted mb-0">Pengumuman</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <p class="fs-4 fw-bold mb-0 text-primary">{{ $stats['totalAgendas'] }}</p>
                    <p class="small text-muted mb-0">Agenda</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <p class="fs-4 fw-bold mb-0 text-primary">{{ $stats['totalStaffMembers'] }}</p>
                    <p class="small text-muted mb-0">Guru/Staf</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <p class="fs-4 fw-bold mb-0 text-primary">{{ $stats['totalFacilities'] }}</p>
                    <p class="small text-muted mb-0">Fasilitas</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <p class="fs-4 fw-bold mb-0 text-primary">{{ $stats['totalAchievements'] }}</p>
                    <p class="small text-muted mb-0">Prestasi</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <p class="fs-4 fw-bold mb-0 text-primary">{{ $stats['totalDownloads'] }}</p>
                    <p class="small text-muted mb-0">Unduhan</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Detailed Stats Row --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-bold small text-muted text-uppercase mb-2">Berita</h6>
                    <p class="mb-1 small">
                        <span class="fw-bold text-success">{{ $stats['publishedPosts'] }}</span> Terbit
                    </p>
                    <p class="mb-0 small">
                        <span class="fw-bold text-secondary">{{ $stats['draftPosts'] }}</span> Draf
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-bold small text-muted text-uppercase mb-2">Pengumuman</h6>
                    <p class="mb-0 small">
                        <span class="fw-bold text-info">{{ $stats['activeAnnouncements'] }}</span> Aktif
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-bold small text-muted text-uppercase mb-2">Agenda</h6>
                    <p class="mb-0 small">
                        <span class="fw-bold text-warning">{{ $stats['upcomingAgendas'] }}</span> Akan Datang
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-bold small text-muted text-uppercase mb-2">Publik</h6>
                    <p class="mb-1 small">
                        <span class="fw-bold text-success">{{ $stats['publicStaffCount'] }}</span> Guru/Staf
                    </p>
                    <p class="mb-1 small">
                        <span class="fw-bold text-success">{{ $stats['publicFacilitiesCount'] }}</span> Fasilitas
                    </p>
                    <p class="mb-1 small">
                        <span class="fw-bold text-success">{{ $stats['publishedAchievements'] }}</span> Prestasi Terbit
                    </p>
                    <p class="mb-0 small">
                        <span class="fw-bold text-success">{{ $stats['publishedDownloads'] }}</span> Unduhan Terbit
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        {{-- Upcoming Agendas --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom-0 pt-3 pb-0">
                    <h6 class="fw-bold small text-muted text-uppercase mb-0">
                        <i class="fas fa-calendar-alt me-1" aria-hidden="true"></i>
                        Agenda Terdekat
                    </h6>
                </div>
                <div class="card-body">
                    @if ($upcomingAgendas->count() > 0)
                        <ul class="list-unstyled mb-0">
                            @foreach ($upcomingAgendas as $agenda)
                                <li class="mb-2 pb-2 border-bottom border-light">
                                    <p class="fw-medium mb-0 small">
                                        <a href="{{ route('admin.agendas.edit', $agenda) }}" class="text-decoration-none">
                                            {{ $agenda->title }}
                                        </a>
                                    </p>
                                    <p class="small text-muted mb-0">
                                        <i class="far fa-clock me-1" aria-hidden="true"></i>
                                        {{ $agenda->starts_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }} WIB
                                    </p>
                                    @if ($agenda->location)
                                        <p class="small text-muted mb-0">
                                            <i class="fas fa-map-marker-alt me-1" aria-hidden="true"></i>
                                            {{ $agenda->location }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="small text-muted mb-0">Tidak ada agenda terdekat.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Active Announcements --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom-0 pt-3 pb-0">
                    <h6 class="fw-bold small text-muted text-uppercase mb-0">
                        <i class="fas fa-bullhorn me-1" aria-hidden="true"></i>
                        Pengumuman Aktif
                    </h6>
                </div>
                <div class="card-body">
                    @if ($activeAnnouncements->count() > 0)
                        <ul class="list-unstyled mb-0">
                            @foreach ($activeAnnouncements as $announcement)
                                <li class="mb-2 pb-2 border-bottom border-light">
                                    <p class="fw-medium mb-0 small">
                                        @if ($announcement->is_pinned)
                                            <i class="fas fa-thumbtack text-warning me-1" aria-hidden="true" title="Disematkan"></i>
                                        @endif
                                        <a href="{{ route('admin.announcements.edit', $announcement) }}" class="text-decoration-none">
                                            {{ $announcement->title }}
                                        </a>
                                    </p>
                                    <p class="small text-muted mb-0">
                                        {{ $announcement->summary ? Str::limit($announcement->summary, 80) : '' }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="small text-muted mb-0">Tidak ada pengumuman aktif.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Recent Posts --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom-0 pt-3 pb-0">
                    <h6 class="fw-bold small text-muted text-uppercase mb-0">
                        <i class="fas fa-newspaper me-1" aria-hidden="true"></i>
                        Berita Terbaru
                    </h6>
                </div>
                <div class="card-body">
                    @if ($recentPosts->count() > 0)
                        <ul class="list-unstyled mb-0">
                            @foreach ($recentPosts as $post)
                                <li class="mb-2 pb-2 border-bottom border-light">
                                    <p class="fw-medium mb-0 small">
                                        <a href="{{ route('admin.posts.edit', $post) }}" class="text-decoration-none">
                                            {{ $post->title }}
                                        </a>
                                    </p>
                                    <p class="small text-muted mb-0">
                                        @if ($post->category)
                                            <span class="badge bg-secondary">{{ $post->category->name }}</span>
                                        @endif
                                        @if ($post->status === \App\Enums\PostStatus::Published)
                                            <span class="badge bg-success">Terbit</span>
                                        @else
                                            <span class="badge bg-secondary">Draf</span>
                                        @endif
                                        @if ($post->author)
                                            <span class="text-muted">{{ $post->author->name }}</span>
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="small text-muted mb-0">Belum ada berita.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <h6 class="fw-bold small text-muted text-uppercase mb-0">
                <i class="fas fa-bolt me-1" aria-hidden="true"></i>
                Tindakan Cepat
            </h6>
        </div>
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.pages.create') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus me-1" aria-hidden="true"></i> Halaman
                </a>
                <a href="{{ route('admin.posts.create') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus me-1" aria-hidden="true"></i> Berita
                </a>
                <a href="{{ route('admin.announcements.create') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus me-1" aria-hidden="true"></i> Pengumuman
                </a>
                <a href="{{ route('admin.agendas.create') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus me-1" aria-hidden="true"></i> Agenda
                </a>
                <a href="{{ route('admin.staff-members.create') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus me-1" aria-hidden="true"></i> Guru/Staf
                </a>
                <a href="{{ route('admin.facilities.create') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus me-1" aria-hidden="true"></i> Fasilitas
                </a>
                <a href="{{ route('admin.achievements.create') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus me-1" aria-hidden="true"></i> Prestasi
                </a>
                <a href="{{ route('admin.downloads.create') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus me-1" aria-hidden="true"></i> Unduhan
                </a>
                <a href="{{ route('admin.site-settings.edit') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-cog me-1" aria-hidden="true"></i> Pengaturan Situs
                </a>
            </div>
        </div>
    </div>
@endsection