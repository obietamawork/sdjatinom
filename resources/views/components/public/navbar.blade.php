<nav class="navbar navbar-expand-xl public-navbar sticky-top" aria-label="Navigasi utama">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}">
            @php
                $navSettings = app(\App\Services\Settings\SiteSettingService::class)->get();
                $brandName = $navSettings->school_short_name ?: ($navSettings->school_name ?: 'SD Negeri 1 Jatinom');
            @endphp
            <x-brand-logo alt="" class="public-navbar__logo" />
            <span class="navbar-brand__copy">
                <span>{{ $brandName }}</span>
                @if ($navSettings->school_name && $navSettings->school_short_name !== $navSettings->school_name)
                    <small>Kabupaten Wonogiri</small>
                @endif
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPublic"
                aria-controls="navbarPublic" aria-expanded="false" aria-label="Buka menu navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarPublic">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Beranda</a>
                </li>

                {{-- Profil Sekolah dropdown --}}
                @php
                    $profileSlugs = ['profil-sekolah', 'sejarah-sekolah', 'visi-misi', 'struktur-organisasi'];
                    $profilePages = $navigationPages->filter(fn($p) => in_array($p->slug, $profileSlugs));
                    $isProfileActive = request()->routeIs('pages.show') && $profilePages->contains('slug', request()->route('page')?->slug ?? request()->segment(2));
                @endphp
                @if ($profilePages->isNotEmpty())
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ $isProfileActive ? 'active' : '' }}" href="#" id="profileDropdown" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                            Profil Sekolah
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="profileDropdown">
                            @foreach ($profilePages as $page)
                                <li>
                                    <a class="dropdown-item {{ request()->route('page')?->slug === $page->slug ? 'active' : '' }}"
                                       href="{{ route('pages.show', $page) }}">
                                        {{ $page->title }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endif

                {{-- Informasi dropdown --}}
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs('posts.*') || request()->routeIs('announcements.*') || request()->routeIs('agendas.*') || request()->routeIs('pages.index') ? 'active' : '' }}"
                       href="#" id="infoDropdown" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        Informasi
                    </a>
                    <ul class="dropdown-menu {{ $publishedPages->isNotEmpty() ? 'dropdown-menu--pages' : '' }}" aria-labelledby="infoDropdown">
                        <li><a class="dropdown-item {{ request()->routeIs('posts.*') ? 'active' : '' }}" href="{{ route('posts.index') }}">Berita</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('announcements.*') ? 'active' : '' }}" href="{{ route('announcements.index') }}">Pengumuman</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('agendas.*') ? 'active' : '' }}" href="{{ route('agendas.index') }}">Agenda</a></li>
                        <li><hr class="dropdown-divider"></li>
                        @if ($publishedPages->isEmpty())
                            {{-- Keep /halaman reachable even before any page is published --}}
                            <li><a class="dropdown-item {{ request()->routeIs('pages.index') ? 'active' : '' }}" href="{{ route('pages.index') }}">Halaman Sekolah</a></li>
                        @else
                            <li><h6 class="dropdown-header">Halaman Sekolah</h6></li>
                            <li>
                                <ul class="dropdown-pages-grid">
                                    @foreach ($publishedPages as $menuPage)
                                        <li>
                                            <a class="dropdown-item {{ request()->route('page')?->slug === $menuPage->slug ? 'active' : '' }}"
                                               href="{{ route('pages.show', $menuPage) }}">{{ $menuPage->title }}</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                            <li><a class="dropdown-item dropdown-all-pages {{ request()->routeIs('pages.index') ? 'active' : '' }}" href="{{ route('pages.index') }}">Lihat semua halaman &rarr;</a></li>
                        @endif
                    </ul>
                </li>

                {{-- Direktori dropdown --}}
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs('staff-members.*') || request()->routeIs('facilities.*') || request()->routeIs('achievements.*') || request()->routeIs('downloads.*') ? 'active' : '' }}"
                       href="#" id="dirDropdown" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        Direktori
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="dirDropdown">
                        <li><a class="dropdown-item {{ request()->routeIs('staff-members.*') ? 'active' : '' }}" href="{{ route('staff-members.index') }}">Guru dan Staf</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('facilities.*') ? 'active' : '' }}" href="{{ route('facilities.index') }}">Fasilitas</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('achievements.*') ? 'active' : '' }}" href="{{ route('achievements.index') }}">Prestasi</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('downloads.*') ? 'active' : '' }}" href="{{ route('downloads.index') }}">Unduhan</a></li>
                    </ul>
                </li>

                {{-- Galeri dropdown --}}
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs('photo-gallery.*') || request()->routeIs('video-gallery.*') ? 'active' : '' }}"
                       href="#" id="galleryDropdown" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        Galeri
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="galleryDropdown">
                        <li><a class="dropdown-item {{ request()->routeIs('photo-gallery.*') ? 'active' : '' }}" href="{{ route('photo-gallery.index') }}">Galeri Foto</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('video-gallery.*') ? 'active' : '' }}" href="{{ route('video-gallery.index') }}">Galeri Video</a></li>
                    </ul>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('ppdb.*') ? 'active' : '' }}" href="{{ route('ppdb.index') }}">
                        <i class="fas fa-user-graduate me-1" aria-hidden="true"></i>
                        PPDB
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('complaints.*') ? 'active' : '' }}" href="{{ route('complaints.index') }}">
                        <i class="fas fa-comment-dots me-1" aria-hidden="true"></i>
                        Pengaduan
                    </a>
                </li>

                {{-- Contact --}}
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('contact.*') ? 'active' : '' }}" href="{{ route('contact.index') }}">
                        <i class="fas fa-envelope me-1" aria-hidden="true"></i>
                        Kontak
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('search.*') ? 'active' : '' }}" href="{{ route('search.index') }}">
                        <i class="fas fa-search me-1" aria-hidden="true"></i>
                        Cari
                    </a>
                </li>

                {{-- Other pages --}}
                @php
                    $otherPages = $navigationPages->reject(fn($p) => in_array($p->slug, $profileSlugs));
                @endphp
                @if ($otherPages->isNotEmpty())
                    @foreach ($otherPages as $navPage)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->route('page')?->slug === $navPage->slug ? 'active' : '' }}"
                               href="{{ route('pages.show', $navPage) }}">
                                {{ $navPage->title }}
                            </a>
                        </li>
                    @endforeach
                @endif
            </ul>
        </div>
    </div>
</nav>
