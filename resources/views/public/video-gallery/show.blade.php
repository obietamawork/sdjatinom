@extends('layouts.public')

@section('title', $galleryVideo->title . ' | Galeri Video')
@section('meta_description', $galleryVideo->description ?? 'Video ' . $galleryVideo->title)

@section('content')
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('video-gallery.index') }}">Galeri Video</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $galleryVideo->title }}</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <h1 class="h2 fw-bold mb-3">{{ $galleryVideo->title }}</h1>

            {{-- Click-to-load video player --}}
            <div class="position-relative mb-4"
                 style="padding-top: 56.25%; background: var(--color-ink); border: 1px solid var(--color-rule-strong); overflow: hidden;"
                 data-youtube-id="{{ $galleryVideo->youtube_id }}"
                 data-youtube-privacy-url="https://www.youtube-nocookie.com/embed/{{ $galleryVideo->youtube_id }}"
                 data-click-to-load>
                {{-- Placeholder --}}
                <div class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center"
                     style="background: linear-gradient(135deg, var(--color-secondary) 0%, var(--color-ink) 100%);">
                    <button type="button"
                            class="btn btn-lg p-0 border-0"
                            data-play-button
                            aria-label="Putar video {{ $galleryVideo->title }}">
                        <i class="fas fa-play-circle fa-5x text-white" style="opacity: 0.85; transition: opacity 0.2s;" aria-hidden="true"></i>
                    </button>
                    <p class="text-white-50 small fw-medium mt-2 px-4 text-center">{{ $galleryVideo->title }}</p>
                </div>

                {{-- Noscript fallback --}}
                <noscript>
                    <div class="position-absolute bottom-0 start-0 w-100 p-3 text-center">
                        <a href="{{ $galleryVideo->youtube_url }}" class="text-white" target="_blank" rel="noopener">
                            Buka video di YouTube
                        </a>
                    </div>
                </noscript>
            </div>

            @if ($galleryVideo->description)
                <div class="mb-4">
                    <p class="text-muted">{{ $galleryVideo->description }}</p>
                </div>
            @endif

            <a href="{{ $galleryVideo->youtube_url }}" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">
                <i class="fab fa-youtube me-1" aria-hidden="true"></i>
                Buka di YouTube
            </a>

            <div class="mt-4">
                <a href="{{ route('video-gallery.index') }}" class="text-decoration-none">
                    <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
                    Kembali ke Galeri Video
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite(['resources/js/youtube-click-to-load.js'])
@endpush
