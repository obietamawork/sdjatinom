@extends('layouts.public')

@section('title', 'Kontak — SD Negeri 1 Jatinom')
@section('meta_description', 'Informasi kontak resmi SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri.')
@section('canonical', route('contact.index'))
@section('og_title', 'Kontak — SD Negeri 1 Jatinom')
@section('og_description', 'Informasi kontak resmi SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri.')
@section('og_url', route('contact.index'))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Kontak'],
    ]" />

    <x-public.page-header
        title="Kontak"
        subtitle="Informasi kontak resmi SD Negeri 1 Jatinom"
        icon="fas fa-address-card"
    />

    @php
        $hasContact = $siteSettings->phone || $siteSettings->email || $siteSettings->office_hours;
        $hasSocial = $siteSettings->facebook_url || $siteSettings->instagram_url || $siteSettings->youtube_url;
        $hasAddress = $siteSettings->address;
    @endphp

    {{-- School Identity --}}
    <section class="contact-surface">
        <div class="contact-surface__identity">
            <span class="contact-surface__mark" aria-hidden="true">
                <i class="fas fa-school"></i>
            </span>
            <div>
                <h2>{{ $siteSettings->school_name ?? 'SD Negeri 1 Jatinom' }}</h2>
                <p>{{ $siteSettings->tagline ?: 'Situs resmi SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri.' }}</p>
            </div>
        </div>

        {{-- Address --}}
        @if ($hasAddress)
            <article class="contact-surface__card">
                <span class="contact-surface__icon" aria-hidden="true">
                    <i class="fas fa-map-marker-alt"></i>
                </span>
                <h3>Alamat</h3>
                <address>{!! nl2br(e($siteSettings->address)) !!}</address>
                @if ($siteSettings->maps_url)
                    <a href="{{ $siteSettings->maps_url }}" target="_blank" rel="noopener noreferrer" class="section-action-link">
                        Buka di Google Maps
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                @endif
            </article>
        @else
            <article class="contact-surface__card">
                <span class="contact-surface__icon" aria-hidden="true">
                    <i class="fas fa-map-marker-alt"></i>
                </span>
                <h3>Alamat</h3>
                <p>Informasi alamat sekolah sedang dilengkapi.</p>
            </article>
        @endif

        {{-- Contact --}}
        @if ($hasContact)
            <article class="contact-surface__card contact-surface__card--wide">
                <span class="contact-surface__icon" aria-hidden="true">
                    <i class="fas fa-phone-alt"></i>
                </span>
                <h3>Kontak Resmi</h3>
                <div class="contact-surface__list">
                    @if ($siteSettings->phone)
                        <p><i class="fas fa-phone" aria-hidden="true"></i>{{ $siteSettings->phone }}</p>
                    @endif
                    @if ($siteSettings->email)
                        <p><i class="fas fa-envelope" aria-hidden="true"></i>{{ $siteSettings->email }}</p>
                    @endif
                    @if ($siteSettings->office_hours)
                        <p><i class="fas fa-clock" aria-hidden="true"></i>{{ $siteSettings->office_hours }}</p>
                    @endif
                </div>
            </article>
        @else
            <article class="contact-surface__card contact-surface__card--wide">
                <span class="contact-surface__icon" aria-hidden="true">
                    <i class="fas fa-phone-alt"></i>
                </span>
                <h3>Layanan Informasi</h3>
                <p>Nomor telepon, email, dan jam layanan sedang dilengkapi.</p>
                <a href="{{ route('announcements.index') }}" class="section-action-link">
                    Lihat pengumuman resmi
                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </article>
        @endif
    </section>

    <section class="contact-route-grid" aria-label="Informasi publik terkait">
        <a href="{{ route('announcements.index') }}">
            <i class="fas fa-bullhorn" aria-hidden="true"></i>
            <span>Pengumuman</span>
        </a>
        <a href="{{ route('agendas.index') }}">
            <i class="fas fa-calendar-alt" aria-hidden="true"></i>
            <span>Agenda</span>
        </a>
        <a href="{{ route('staff-members.index') }}">
            <i class="fas fa-users" aria-hidden="true"></i>
            <span>Guru &amp; Staf</span>
        </a>
        <a href="{{ route('search.index') }}">
            <i class="fas fa-search" aria-hidden="true"></i>
            <span>Pencarian</span>
        </a>
    </section>

    {{-- Social Media --}}
    @if ($hasSocial)
        <section class="mb-5">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="text-center mb-4">
                        <h2 class="h4 fw-bold mb-1">Media Sosial</h2>
                        <p class="text-muted small">Ikuti kami di media sosial untuk informasi terbaru</p>
                    </div>
                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        @if ($siteSettings->facebook_url)
                            <a href="{{ $siteSettings->facebook_url }}"
                               target="_blank" rel="noopener noreferrer"
                               class="btn-public-outline"
                               aria-label="Facebook SD Negeri 1 Jatinom">
                                <i class="fab fa-facebook-f me-2" aria-hidden="true"></i>
                                Facebook
                            </a>
                        @endif
                        @if ($siteSettings->instagram_url)
                            <a href="{{ $siteSettings->instagram_url }}"
                               target="_blank" rel="noopener noreferrer"
                               class="btn-public-outline"
                               aria-label="Instagram SD Negeri 1 Jatinom">
                                <i class="fab fa-instagram me-2" aria-hidden="true"></i>
                                Instagram
                            </a>
                        @endif
                        @if ($siteSettings->youtube_url)
                            <a href="{{ $siteSettings->youtube_url }}"
                               target="_blank" rel="noopener noreferrer"
                               class="btn-public-outline"
                               aria-label="YouTube SD Negeri 1 Jatinom">
                                <i class="fab fa-youtube me-2" aria-hidden="true"></i>
                                YouTube
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection
