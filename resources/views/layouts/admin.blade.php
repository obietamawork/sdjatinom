<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'SD Negeri 1 Jatinom')) — Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="admin-shell">
    {{-- Top header bar --}}
    <header class="admin-topbar">
        <span class="fw-bold">{{ app(\App\Services\Settings\SiteSettingService::class)->schoolName() }}</span>
        <small>Panel Admin</small>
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
