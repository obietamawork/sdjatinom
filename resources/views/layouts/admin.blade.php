<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dasbor') | Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="admin-shell">
    {{-- Top header bar --}}
    <header class="admin-topbar">
        <x-brand-logo alt="" class="admin-topbar__logo" />
        <span class="admin-topbar__brand">{{ app(\App\Services\Settings\SiteSettingService::class)->schoolName() }}</span>
        <small>Panel Admin</small>
        <span class="admin-topbar__spacer"></span>
        <a href="{{ route('home') }}" class="admin-topbar__view-site">
            <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
            <span>Lihat Situs</span>
        </a>
        <form method="POST" action="{{ route('admin.logout') }}" class="admin-topbar__logout-form">
            @csrf
            <button type="submit" class="admin-topbar__logout">
                <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                Keluar
            </button>
        </form>
    </header>

    <div class="admin-layout">
        {{-- Sidebar placeholder --}}
        <aside class="admin-sidebar">
            <nav class="p-3" aria-label="Navigasi admin">
                <p class="admin-sidebar__label">Menu</p>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}"
                           class="nav-link @if (request()->routeIs('admin.dashboard')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-tachometer-alt me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Dasbor
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.pages.index') }}"
                           class="nav-link @if (request()->routeIs('admin.pages.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-file-lines me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Halaman
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.posts.index') }}"
                           class="nav-link @if (request()->routeIs('admin.posts.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-newspaper me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Berita
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.categories.index') }}"
                           class="nav-link @if (request()->routeIs('admin.categories.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-tags me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Kategori Berita
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.announcements.index') }}"
                           class="nav-link @if (request()->routeIs('admin.announcements.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-bullhorn me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Pengumuman
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.agendas.index') }}"
                           class="nav-link @if (request()->routeIs('admin.agendas.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-calendar-alt me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Agenda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.staff-members.index') }}"
                           class="nav-link @if (request()->routeIs('admin.staff-members.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-users me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Guru dan Staf
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.facilities.index') }}"
                           class="nav-link @if (request()->routeIs('admin.facilities.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-building me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Fasilitas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.achievements.index') }}"
                           class="nav-link @if (request()->routeIs('admin.achievements.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-trophy me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Prestasi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.downloads.index') }}"
                           class="nav-link @if (request()->routeIs('admin.downloads.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-download me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Unduhan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.hero-slides.index') }}"
                           class="nav-link @if (request()->routeIs('admin.hero-slides.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-image me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Carousel Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.gallery-albums.index') }}"
                           class="nav-link @if (request()->routeIs('admin.gallery-albums.*') || request()->routeIs('admin.gallery-albums.photos.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-images me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Album Galeri
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.gallery-videos.index') }}"
                           class="nav-link @if (request()->routeIs('admin.gallery-videos.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-video me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Video Galeri
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.ppdb.applicants.index') }}"
                           class="nav-link @if (request()->routeIs('admin.ppdb.applicants.*') || request()->routeIs('admin.ppdb.recap.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-user-graduate me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Pendaftar PPDB
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.ppdb.periods.index') }}"
                           class="nav-link @if (request()->routeIs('admin.ppdb.periods.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-calendar-check me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Periode PPDB
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.complaints.index') }}"
                           class="nav-link @if (request()->routeIs('admin.complaints.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-comment-dots me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Kritik & Pengaduan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.ai-usage.index') }}"
                           class="nav-link @if (request()->routeIs('admin.ai-usage.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-chart-line me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Audit Penggunaan AI
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.profile.edit') }}"
                           class="nav-link @if (request()->routeIs('admin.profile.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-user-shield me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Profil Admin
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.site-settings.edit') }}"
                           class="nav-link @if (request()->routeIs('admin.site-settings.*')) fw-bold text-primary @else text-dark @endif">
                            <i class="fas fa-cog me-2" aria-hidden="true" style="width: 1.25rem;"></i>
                            Pengaturan Situs
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        {{-- Content area --}}
        <main class="admin-content">
            <x-ui.flash-message />
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
