@extends('layouts.public')

@section('title', $schoolName)

@section('meta_description', $siteSettings->meta_description ?? 'Situs resmi SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri')

@section('content')
    {{-- ============================================
        1. Premium Hero Carousel
    ============================================ --}}
    @php
        $slideCount = count($heroSlides);
    @endphp
    <section class="hero-section" style="margin-top: calc(var(--navbar-height) * -1);"
             aria-label="Hero utama"
             @if ($slideCount > 1)
             role="region"
             aria-roledescription="carousel"
             aria-label="Carousel beranda sekolah"
             @endif>
        <div class="container position-relative">
            @if ($slideCount > 1)
                {{-- Carousel mode --}}
                <div class="hero-carousel"
                     data-carousel-interval="{{ config('media.hero_carousel.autoplay_interval_ms', 6500) }}">
                    <div class="hero-carousel__track">
                        @foreach ($heroSlides as $index => $slide)
                            @php $slide = (object) $slide; @endphp
                            <div class="hero-carousel__slide {{ $index === 0 ? 'active' : '' }}"
                                 role="group"
                                 aria-roledescription="slide"
                                 aria-label="{{ __('Slide') }} {{ $index + 1 }} {{ __('dari') }} {{ $slideCount }}"
                                 @if (!$loop->first) inert @endif>
                                <x-public.responsive-image
                                    :photo="$slide"
                                    context="hero"
                                    :alt="$slide->alt_text ?? 'Foto SD Negeri 1 Jatinom'"
                                    class="hero-carousel__image"
                                    :loading="$index === 0 ? 'eager' : 'lazy'"
                                    :fetchPriority="$index === 0 ? 'high' : 'low'"
                                />
                                <div class="hero-carousel__overlay" aria-hidden="true"></div>
                                <div class="hero-carousel__content">
                                    <div class="hero-eyebrow">
                                        <i class="fas fa-graduation-cap" aria-hidden="true"></i>
                                        Website Resmi
                                    </div>
                                    <h1 class="hero-title">{{ $schoolName }}</h1>
                                    @if ($slide->title ?? false)
                                        <p class="hero-description">{{ $slide->title }}</p>
                                    @elseif ($tagline)
                                        <p class="hero-description">{{ $tagline }}</p>
                                    @endif
                                    <p class="hero-description d-none d-md-block">{{ $slide->subtitle ?? $heroDescription }}</p>
                                    <div class="hero-carousel__cta">
                                        @if (($slide->button_label ?? false) && ($slide->button_url ?? false))
                                            <a href="{{ $slide->button_url }}" class="btn-hero-primary">
                                                <i class="fas fa-arrow-right me-1" aria-hidden="true"></i>
                                                {{ $slide->button_label }}
                                            </a>
                                        @elseif ($hasProfilePage)
                                            <a href="{{ route('pages.show', ['page' => 'profil-sekolah']) }}" class="btn-hero-primary">
                                                <i class="fas fa-school me-1" aria-hidden="true"></i>
                                                Profil Sekolah
                                            </a>
                                        @endif
                                        <a href="{{ route('posts.index') }}" class="btn-hero-secondary">
                                            <i class="fas fa-newspaper me-1" aria-hidden="true"></i>
                                            Berita Terbaru
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Controls --}}
                    <div class="hero-carousel__controls" role="toolbar" aria-label="Kontrol carousel">
                        <button class="hero-carousel__btn hero-carousel__btn--prev" aria-label="Slide sebelumnya" type="button">
                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        </button>
                        <div class="hero-carousel__indicators" role="tablist" aria-label="Indikator slide">
                            @foreach ($heroSlides as $index => $slide)
                                <button class="hero-carousel__dot {{ $index === 0 ? 'active' : '' }}"
                                        role="tab"
                                        aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                                        aria-label="Slide {{ $index + 1 }}"
                                        data-slide="{{ $index }}"
                                        type="button">
                                </button>
                            @endforeach
                        </div>
                        <button class="hero-carousel__btn hero-carousel__btn--next" aria-label="Slide berikutnya" type="button">
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            @elseif ($slideCount === 1)
                {{-- Single photo -- static hero --}}
                @php $slide = (object) $heroSlides[0]; @endphp
                <div class="hero-static">
                    <x-public.responsive-image
                        :photo="$slide"
                        context="hero"
                        :alt="$slide->alt_text ?? 'Foto SD Negeri 1 Jatinom'"
                        class="hero-static__image"
                        loading="eager"
                        fetchPriority="high"
                    />
                    <div class="hero-carousel__overlay" aria-hidden="true"></div>
                    <div class="hero-carousel__content">
                        <div class="hero-eyebrow">
                            <i class="fas fa-graduation-cap" aria-hidden="true"></i>
                            Website Resmi
                        </div>
                        <h1 class="hero-title">{{ $schoolName }}</h1>
                        @if ($slide->title ?? false)
                            <p class="hero-description">{{ $slide->title }}</p>
                        @elseif ($tagline)
                            <p class="hero-description">{{ $tagline }}</p>
                        @endif
                        <p class="hero-description d-none d-md-block">{{ $slide->subtitle ?? $heroDescription }}</p>
                        <div class="hero-carousel__cta">
                            @if (($slide->button_label ?? false) && ($slide->button_url ?? false))
                                <a href="{{ $slide->button_url }}" class="btn-hero-primary">
                                    <i class="fas fa-arrow-right me-1" aria-hidden="true"></i>
                                    {{ $slide->button_label }}
                                </a>
                            @elseif ($hasProfilePage)
                                <a href="{{ route('pages.show', ['page' => 'profil-sekolah']) }}" class="btn-hero-primary">
                                    <i class="fas fa-school me-1" aria-hidden="true"></i>
                                    Profil Sekolah
                                </a>
                            @endif
                            <a href="{{ route('posts.index') }}" class="btn-hero-secondary">
                                <i class="fas fa-newspaper me-1" aria-hidden="true"></i>
                                Berita Terbaru
                            </a>
                        </div>
                    </div>
                </div>
            @else
                {{-- No photos yet: automatic editorial carousel until real school photos are published --}}
                @php
                    $fallbackSlides = [
                        [
                            'eyebrow' => 'Website Resmi',
                            'title' => $schoolName,
                            'description' => $heroDescription,
                            'icon' => 'fa-school',
                            'label' => 'Informasi resmi',
                            'strong' => 'Berita, agenda, pengumuman',
                            'primaryUrl' => route('announcements.index'),
                            'primaryLabel' => 'Pengumuman',
                            'primaryIcon' => 'fa-bullhorn',
                            'secondaryUrl' => route('contact.index'),
                            'secondaryLabel' => 'Hubungi Sekolah',
                            'secondaryIcon' => 'fa-envelope',
                        ],
                        [
                            'eyebrow' => 'Direktori Sekolah',
                            'title' => 'Kenali Warga dan Fasilitas Sekolah',
                            'description' => 'Akses direktori guru, staf, fasilitas, prestasi, dan dokumen publik sekolah dalam satu tempat.',
                            'icon' => 'fa-users-line',
                            'label' => 'Direktori publik',
                            'strong' => 'Guru, fasilitas, prestasi',
                            'primaryUrl' => route('staff-members.index'),
                            'primaryLabel' => 'Guru & Staf',
                            'primaryIcon' => 'fa-users',
                            'secondaryUrl' => route('facilities.index'),
                            'secondaryLabel' => 'Fasilitas',
                            'secondaryIcon' => 'fa-building',
                        ],
                        [
                            'eyebrow' => 'Informasi Cepat',
                            'title' => 'Cari Informasi Sekolah Lebih Mudah',
                            'description' => 'Gunakan pencarian dan asisten sekolah untuk menemukan informasi resmi dari konten website.',
                            'icon' => 'fa-magnifying-glass-chart',
                            'label' => 'Pencarian & AI',
                            'strong' => 'Tetap aman dengan sumber resmi',
                            'primaryUrl' => route('search.index'),
                            'primaryLabel' => 'Mulai Cari',
                            'primaryIcon' => 'fa-search',
                            'secondaryUrl' => route('photo-gallery.index'),
                            'secondaryLabel' => 'Galeri',
                            'secondaryIcon' => 'fa-images',
                        ],
                    ];
                @endphp
                <div class="hero-carousel hero-carousel--fallback"
                     data-carousel-interval="{{ config('media.hero_carousel.autoplay_interval_ms', 6500) }}"
                     role="region"
                     aria-roledescription="carousel"
                     aria-label="Sorotan informasi sekolah">
                    <div class="hero-carousel__track">
                        @foreach ($fallbackSlides as $index => $slide)
                            <div class="hero-carousel__slide hero-fallback-slide {{ $index === 0 ? 'active' : '' }}"
                                 role="group"
                                 aria-roledescription="slide"
                                 aria-label="Slide {{ $index + 1 }} dari {{ count($fallbackSlides) }}"
                                 @if (!$loop->first) inert @endif>
                                <div class="hero-carousel__content">
                                    <div class="hero-eyebrow">
                                        <i class="fas fa-graduation-cap" aria-hidden="true"></i>
                                        {{ $slide['eyebrow'] }}
                                    </div>
                                    <h1 class="hero-title">{{ $slide['title'] }}</h1>
                                    <p class="hero-description">{{ $slide['description'] }}</p>
                                    <div class="hero-carousel__cta">
                                        <a href="{{ $slide['primaryUrl'] }}" class="btn-hero-primary">
                                            <i class="fas {{ $slide['primaryIcon'] }} me-1" aria-hidden="true"></i>
                                            {{ $slide['primaryLabel'] }}
                                        </a>
                                        <a href="{{ $slide['secondaryUrl'] }}" class="btn-hero-secondary">
                                            <i class="fas {{ $slide['secondaryIcon'] }} me-1" aria-hidden="true"></i>
                                            {{ $slide['secondaryLabel'] }}
                                        </a>
                                    </div>
                                </div>
                                <div class="hero-editorial-visual" aria-hidden="true">
                                    <div class="hero-editorial-visual__beam"></div>
                                    <div class="hero-editorial-visual__photo">
                                        <i class="fas {{ $slide['icon'] }}"></i>
                                    </div>
                                    <div class="hero-editorial-visual__card hero-editorial-visual__card--top">
                                        <span>{{ $slide['label'] }}</span>
                                        <strong>{{ $slide['strong'] }}</strong>
                                    </div>
                                    <div class="hero-editorial-visual__card hero-editorial-visual__card--bottom">
                                        <span>Layanan sekolah</span>
                                        <strong>Publik, ringan, dan mudah diakses</strong>
                                    </div>
                                    <div class="hero-editorial-visual__meta">
                                        <span>SD</span>
                                        <span>Jatinom</span>
                                        <span>Wonogiri</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="hero-carousel__controls" role="toolbar" aria-label="Kontrol carousel">
                        <button class="hero-carousel__btn hero-carousel__btn--prev" aria-label="Slide sebelumnya" type="button">
                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        </button>
                        <div class="hero-carousel__indicators" role="tablist" aria-label="Indikator slide">
                            @foreach ($fallbackSlides as $index => $slide)
                                <button class="hero-carousel__dot {{ $index === 0 ? 'active' : '' }}"
                                        role="tab"
                                        aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                                        aria-label="Slide {{ $index + 1 }}"
                                        data-slide="{{ $index }}"
                                        type="button">
                                </button>
                            @endforeach
                        </div>
                        <button class="hero-carousel__btn hero-carousel__btn--next" aria-label="Slide berikutnya" type="button">
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- ============================================
        2. Quick Actions — 4 × 2 grid (DESKTOP)
    ============================================ --}}
    <section class="section-spacing">
        <div class="container">
            <x-public.section-heading
                title="Informasi Cepat"
                subtitle="Temukan informasi sekolah dengan mudah"
            />

            <div class="quick-links quick-links--rich">
                @if ($hasProfilePage)
                <a href="{{ route('pages.show', ['page' => 'profil-sekolah']) }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-school quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Profil Sekolah</span>
                    <span class="quick-link__description">Identitas dan sejarah sekolah</span>
                </a>
                @endif
                <a href="{{ route('posts.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-newspaper quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Berita</span>
                    <span class="quick-link__description">Kegiatan dan kabar terbaru</span>
                </a>
                <a href="{{ route('announcements.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-bullhorn quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Pengumuman</span>
                    <span class="quick-link__description">Informasi resmi untuk warga sekolah</span>
                </a>
                <a href="{{ route('agendas.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-calendar-alt quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Agenda</span>
                    <span class="quick-link__description">Jadwal kegiatan sekolah</span>
                </a>
                <a href="{{ route('staff-members.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-users quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Guru &amp; Staf</span>
                    <span class="quick-link__description">Direktori pendidik dan tenaga kependidikan</span>
                </a>
                <a href="{{ route('facilities.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-building quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Fasilitas</span>
                    <span class="quick-link__description">Sarana dan prasarana sekolah</span>
                </a>
                <a href="{{ route('achievements.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-trophy quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Prestasi</span>
                    <span class="quick-link__description">Capaian siswa dan sekolah</span>
                </a>
                <a href="{{ route('downloads.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-download quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Unduhan</span>
                    <span class="quick-link__description">Dokumen publik sekolah</span>
                </a>
                <a href="{{ route('photo-gallery.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-images quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Galeri Foto</span>
                    <span class="quick-link__description">Dokumentasi kegiatan sekolah</span>
                </a>
                <a href="{{ route('video-gallery.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-video quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Galeri Video</span>
                    <span class="quick-link__description">Video resmi dari YouTube</span>
                </a>
                <a href="{{ route('search.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-search quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Pencarian</span>
                    <span class="quick-link__description">Cari informasi lintas halaman</span>
                </a>
                <a href="{{ route('contact.index') }}" class="quick-link">
                    <span class="quick-link__icon-wrapper">
                        <i class="fas fa-envelope quick-link__icon" aria-hidden="true"></i>
                    </span>
                    <span class="quick-link__label">Kontak</span>
                    <span class="quick-link__description">Alamat dan kanal resmi</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ============================================
        3. Kabar Sekolah — Asymmetric Layout
    ============================================ --}}
    @if ($latestPosts->isNotEmpty())
        @php $featured = $latestPosts->shift(); @endphp
        <section class="section-spacing" style="background-color: var(--color-surface-soft);">
            <div class="container">
                <x-public.section-heading
                    title="Kabar Sekolah"
                    subtitle="Informasi dan kegiatan terbaru SD Negeri 1 Jatinom"
                    actionUrl="{{ route('posts.index') }}"
                    actionLabel="Lihat Semua"
                />

                <div class="feature-split">
                    {{-- Featured post (7 cols) --}}
                    @if ($featured)
                    <div class="feature-split__featured">
                        <article class="public-card h-100">
                            <div class="public-card__body">
                                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                    @if ($featured->category)
                                        <a href="{{ route('posts.category', $featured->category) }}" class="category-badge">
                                            {{ $featured->category->name }}
                                        </a>
                                    @endif
                                    <span class="date-badge">
                                        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                        {{ $featured->published_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY') }}
                                    </span>
                                </div>
                                <h3 class="public-card__title" style="font-size: 1.25rem;">
                                    <a href="{{ route('posts.show', $featured) }}">{{ $featured->title }}</a>
                                </h3>
                                @if ($featured->excerpt)
                                    <p class="public-card__text">{{ $featured->excerpt }}</p>
                                @endif
                                <div class="public-card__meta">
                                    @if ($featured->author)
                                        <span>
                                            <i class="fas fa-user" aria-hidden="true"></i>
                                            {{ $featured->author->name }}
                                        </span>
                                    @endif
                                    <a href="{{ route('posts.show', $featured) }}" class="section-action-link">
                                        Baca selengkapnya <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                    @endif

                    {{-- Other posts list (5 cols) --}}
                    <div class="feature-split__list">
                        <div class="d-flex flex-column gap-3">
                            @foreach ($latestPosts as $post)
                                <article class="d-flex gap-3 align-items-start">
                                    <div class="flex-shrink-0" style="width: 4px; height: 4px; border-radius: 50%; background: var(--color-primary); margin-top: .65rem;"></div>
                                    <div>
                                        <h3 class="public-card__title mb-1" style="font-size: 1rem;">
                                            <a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a>
                                        </h3>
                                        <div class="d-flex gap-2" style="font-size: .78rem; color: var(--color-text-muted);">
                                            @if ($post->category)
                                                <span>{{ $post->category->name }}</span>
                                                <span aria-hidden="true">·</span>
                                            @endif
                                            <span>{{ $post->published_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY') }}</span>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================
        4. Informasi Hari Ini — Two-Panel
    ============================================ --}}
    @if ($activeAnnouncements->isNotEmpty() || $upcomingAgendas->isNotEmpty())
        <section class="section-spacing">
            <div class="container">
                <x-public.section-heading
                    title="Informasi Hari Ini"
                    subtitle="Pengumuman aktif dan agenda terdekat"
                />

                <div class="row g-4">
                    {{-- Panel: Pengumuman --}}
                    @if ($activeAnnouncements->isNotEmpty())
                        <div class="col-md-6">
                            <div class="info-panel">
                                <div class="info-panel__header">
                                    <i class="fas fa-bullhorn" aria-hidden="true" style="color: var(--color-primary);"></i>
                                    <h3>Pengumuman</h3>
                                    <a href="{{ route('announcements.index') }}" class="section-action-link ms-auto">
                                        Lihat Semua
                                    </a>
                                </div>
                                <ul class="info-panel__list">
                                    @foreach ($activeAnnouncements as $announcement)
                                        <li class="info-panel__item">
                                            <a href="{{ route('announcements.show', $announcement) }}">
                                                @if ($announcement->is_pinned)
                                                    <i class="fas fa-thumbtack" aria-hidden="true" style="color: var(--color-accent); font-size: .75rem; margin-right: .25rem;"></i>
                                                @endif
                                                {{ $announcement->title }}
                                            </a>
                                            @if ($announcement->starts_at)
                                                <div class="info-panel__item-meta">
                                                    <i class="fas fa-clock" aria-hidden="true"></i>
                                                    {{ $announcement->starts_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY') }}
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    {{-- Panel: Agenda --}}
                    @if ($upcomingAgendas->isNotEmpty())
                        <div class="col-md-6">
                            <div class="info-panel">
                                <div class="info-panel__header">
                                    <i class="fas fa-calendar-alt" aria-hidden="true" style="color: var(--color-secondary);"></i>
                                    <h3>Agenda Terdekat</h3>
                                    <a href="{{ route('agendas.index') }}" class="section-action-link ms-auto">
                                        Lihat Semua
                                    </a>
                                </div>
                                <ul class="info-panel__list">
                                    @foreach ($upcomingAgendas as $agenda)
                                        <li class="info-panel__item">
                                            <a href="{{ route('agendas.show', $agenda) }}">
                                                {{ $agenda->title }}
                                            </a>
                                            <div class="info-panel__item-meta">
                                                <span>
                                                    <i class="fas fa-clock" aria-hidden="true"></i>
                                                    {{ $agenda->starts_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }} WIB
                                                </span>
                                                @if ($agenda->location)
                                                    <span>
                                                        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                                                        {{ $agenda->location }}
                                                    </span>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================
        5. Cerita Sekolah — Split Editorial
    ============================================ --}}
    @php
        $profileSectionPage = $hasProfilePage ? \App\Models\Page::where('slug', 'profil-sekolah')->first() : null;
    @endphp
    @if ($profileSectionPage)
        <section class="section-spacing" style="background-color: var(--color-surface-soft);">
            <div class="container">
                <div class="feature-split">
                    <div class="feature-split__content">
                        <h2>{{ $profileSectionPage->title }}</h2>
                        <p>{{ $profileSectionPage->excerpt ?? 'Profil lengkap SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri.' }}</p>
                        <a href="{{ route('pages.show', $profileSectionPage) }}" class="btn-premium-outline">
                            Pelajari Selengkapnya <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    </div>
                    <div class="feature-split__visual">
                        @php
                            $profilePhoto = $recentPhotos->first();
                        @endphp
                        @if ($profilePhoto)
                            <x-public.responsive-image
                                :photo="$profilePhoto"
                                context="feature"
                                :alt="$profilePhoto->alt_text ?? 'Foto SD Negeri 1 Jatinom'"
                                class="feature-split__image"
                            />
                        @else
                            <div class="feature-split__image" style="background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%); border-radius: var(--radius-feature); min-height: 300px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-school" style="font-size: 4rem; color: rgba(255,255,255,.3);" aria-hidden="true"></i>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================
        6. Prestasi atau Fasilitas Unggulan
    ============================================ --}}
    @php
        $hasAchievements = $featuredAchievements->isNotEmpty();
        $hasFacilities = $featuredFacilities->isNotEmpty();
        $hasSpotlight = $hasAchievements || $hasFacilities;
    @endphp
    @if ($hasSpotlight)
        <section class="section-spacing">
            <div class="container">
                <x-public.section-heading
                    title="Sorotan Sekolah"
                    subtitle="Prestasi dan fasilitas unggulan SD Negeri 1 Jatinom"
                />

                <div class="row g-4">
                    @if ($hasAchievements)
                        <div class="col-md-6">
                            <div class="public-card h-100">
                                <div class="public-card__body">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: var(--radius-control); background: rgba(199,146,62,.1); flex-shrink: 0;">
                                            <i class="fas fa-trophy" style="color: var(--color-accent); font-size: 1.2rem;" aria-hidden="true"></i>
                                        </span>
                                        <h3 class="mb-0" style="font-size: 1.15rem; font-weight: 600;">Prestasi Terbaru</h3>
                                    </div>
                                    <div class="d-flex flex-column gap-3">
                                        @foreach ($featuredAchievements as $achievement)
                                            <div>
                                                <a href="{{ route('achievements.show', $achievement) }}" class="fw-medium text-decoration-none" style="color: var(--color-text); font-size: .9rem;">
                                                    {{ $achievement->title }}
                                                </a>
                                                <div style="font-size: .78rem; color: var(--color-text-muted);">
                                                    {{ $achievement->level->label() }} — {{ $achievement->category->label() }}
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="mt-3">
                                        <a href="{{ route('achievements.index') }}" class="section-action-link">
                                            Lihat Semua Prestasi <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($hasFacilities)
                        <div class="col-md-6">
                            <div class="public-card h-100">
                                <div class="public-card__body">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: var(--radius-control); background: rgba(180,83,60,.08); flex-shrink: 0;">
                                            <i class="fas fa-building" style="color: var(--color-primary); font-size: 1.2rem;" aria-hidden="true"></i>
                                        </span>
                                        <h3 class="mb-0" style="font-size: 1.15rem; font-weight: 600;">Fasilitas Unggulan</h3>
                                    </div>
                                    <div class="d-flex flex-column gap-3">
                                        @foreach ($featuredFacilities as $facility)
                                            <div>
                                                <a href="{{ route('facilities.show', $facility) }}" class="fw-medium text-decoration-none" style="color: var(--color-text); font-size: .9rem;">
                                                    {{ $facility->name }}
                                                </a>
                                                <div style="font-size: .78rem; color: var(--color-text-muted);">
                                                    {{ $facility->type->label() }} @if ($facility->quantity) — {{ $facility->quantity }} unit @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="mt-3">
                                        <a href="{{ route('facilities.index') }}" class="section-action-link">
                                            Lihat Semua Fasilitas <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================
        7. Galeri Terbaru — Image Strip
    ============================================ --}}
    @if ($recentPhotos->isNotEmpty())
        <section class="section-spacing" style="background-color: var(--color-surface-soft);">
            <div class="container">
                <x-public.section-heading
                    title="Galeri Terbaru"
                    subtitle="Momen dan kegiatan terkini di SD Negeri 1 Jatinom"
                    actionUrl="{{ route('photo-gallery.index') }}"
                    actionLabel="Lihat Semua"
                />

                <div class="image-strip">
                    @foreach ($recentPhotos as $photo)
                        <div class="image-strip__item">
                            <x-public.responsive-image
                                :photo="$photo"
                                context="card"
                                :alt="$photo->alt_text ?? 'Foto kegiatan'"
                                class="w-100"
                            />
                            @if ($photo->caption)
                                <div class="image-strip__caption">{{ Str::limit($photo->caption, 60) }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============================================
        8. Compact Closing CTA
    ============================================ --}}
    @php
        $ctaDestinations = [];
        if ($hasProfilePage) $ctaDestinations[] = ['url' => route('pages.show', ['page' => 'profil-sekolah']), 'label' => 'Profil Sekolah', 'icon' => 'fa-school'];
        $ctaDestinations[] = ['url' => route('posts.index'), 'label' => 'Berita Terbaru', 'icon' => 'fa-newspaper'];
        $ctaDestinations[] = ['url' => route('photo-gallery.index'), 'label' => 'Galeri Foto', 'icon' => 'fa-images'];
        $ctaDestinations[] = ['url' => route('contact.index'), 'label' => 'Kontak', 'icon' => 'fa-envelope'];
    @endphp
    @if (!empty($ctaDestinations))
        <section class="closing-cta">
            <div class="container">
                <h2>Jelajahi Lebih Lanjut</h2>
                <p>Temukan informasi lengkap tentang SD Negeri 1 Jatinom</p>
                <div class="cta-buttons">
                    @foreach ($ctaDestinations as $cta)
                        <a href="{{ $cta['url'] }}" class="btn-hero-primary">
                            <i class="fas {{ $cta['icon'] }} me-1" aria-hidden="true"></i>
                            {{ $cta['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const carousel = document.querySelector('.hero-carousel');
    if (!carousel) return;

    const track = carousel.querySelector('.hero-carousel__track');
    if (!track) return;

    const slides = track.querySelectorAll('.hero-carousel__slide');
    const dots = carousel.querySelectorAll('.hero-carousel__dot');
    const prevBtn = carousel.querySelector('.hero-carousel__btn--prev');
    const nextBtn = carousel.querySelector('.hero-carousel__btn--next');

    let currentIndex = 0;
    let autoplayInterval = parseInt(carousel.dataset.carouselInterval) || 6500;
    let isPaused = false;
    let autoplayTimer = null;

    function showSlide(index) {
        slides.forEach((s, i) => {
            s.classList.toggle('active', i === index);
            s.toggleAttribute('inert', i !== index);
        });
        dots.forEach((d, i) => {
            d.classList.toggle('active', i === index);
            d.setAttribute('aria-selected', i === index ? 'true' : 'false');
        });
        currentIndex = index;
    }

    function nextSlide() {
        const next = (currentIndex + 1) % slides.length;
        showSlide(next);
    }

    function prevSlide() {
        const prev = (currentIndex - 1 + slides.length) % slides.length;
        showSlide(prev);
    }

    function startAutoplay() {
        if (autoplayTimer) clearInterval(autoplayTimer);
        if (isPaused) return;
        autoplayTimer = setInterval(nextSlide, autoplayInterval);
    }

    function pauseAutoplay() {
        if (autoplayTimer) clearInterval(autoplayTimer);
        autoplayTimer = null;
        isPaused = true;
    }

    function resumeAutoplay() {
        isPaused = false;
        startAutoplay();
    }

    // Controls
    function restartAutoplay() {
        isPaused = false;
        startAutoplay();
    }

    if (prevBtn) prevBtn.addEventListener('click', function () { prevSlide(); restartAutoplay(); });
    if (nextBtn) nextBtn.addEventListener('click', function () { nextSlide(); restartAutoplay(); });
    dots.forEach(d => d.addEventListener('click', function () {
        const idx = parseInt(this.dataset.slide);
        showSlide(idx);
        restartAutoplay();
    }));

    // Keyboard
    carousel.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') { prevSlide(); restartAutoplay(); }
        if (e.key === 'ArrowRight') { nextSlide(); restartAutoplay(); }
    });

    // Hover pause
    carousel.addEventListener('mouseenter', function () { pauseAutoplay(); });
    carousel.addEventListener('mouseleave', function () { resumeAutoplay(); });

    // Focus pause
    carousel.addEventListener('focusin', function () { pauseAutoplay(); });

    // Visibility
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            pauseAutoplay();
        } else {
            resumeAutoplay();
        }
    });

    // Reduced motion
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (prefersReducedMotion.matches) {
        pauseAutoplay();
    }
    prefersReducedMotion.addEventListener('change', function (e) {
        if (e.matches) { pauseAutoplay(); } else { resumeAutoplay(); }
    });

    // Start
    startAutoplay();
});
</script>
@endpush
