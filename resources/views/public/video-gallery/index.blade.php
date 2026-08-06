@extends('layouts.public')

@section('title', 'Galeri Video — ' . config('app.name'))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Galeri Video'],
    ]" />

    <x-public.page-header
        title="Galeri Video"
        subtitle="Tonton video-video kegiatan dan informasi dari SD Negeri 1 Jatinom"
    />

    @if ($videos->count() > 0)
        <div class="row g-4">
            @foreach ($videos as $video)
                <div class="col-12 col-md-6 col-lg-4">
                    <a href="{{ route('video-gallery.show', $video) }}" class="text-decoration-none">
                        <div class="public-card">
                            <div class="video-placeholder">
                                <div class="video-placeholder__content">
                                    <i class="fas fa-play-circle video-placeholder__icon" aria-hidden="true"></i>
                                    <span class="video-placeholder__title">{{ $video->title }}</span>
                                </div>
                            </div>
                            <div class="public-card__body">
                                <h3 class="public-card__title mb-1">{{ $video->title }}</h3>
                                @if ($video->description)
                                    <p class="public-card__text">{{ Str::limit($video->description, 100) }}</p>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        @if ($videos->hasPages())
            <div class="mt-4 public-pagination">
                {{ $videos->links() }}
            </div>
        @endif
    @else
        <x-public.empty-state
            icon="fas fa-video"
            message="Belum ada video yang tersedia."
            actionUrl="{{ route('photo-gallery.index') }}"
            actionLabel="Kembali"
        />
    @endif
@endsection