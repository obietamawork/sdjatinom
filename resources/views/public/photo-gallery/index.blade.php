@extends('layouts.public')

@section('title', 'Galeri Foto')
@section('meta_description', 'Album foto kegiatan dan momen sekolah SD Negeri 1 Jatinom.')

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Galeri Foto'],
    ]" />

    <x-public.page-header
        title="Galeri Foto"
        subtitle="Jelajahi foto-foto kegiatan dan momen di SD Negeri 1 Jatinom"
    />

    @if ($albums->count() > 0)
        <div class="row g-4">
            @foreach ($albums as $album)
                @php $cover = $album->coverPhoto(); @endphp
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="{{ route('photo-gallery.show', $album) }}" class="text-decoration-none">
                        <div class="public-card">
                            <div style="position: relative; padding-top: 75%; overflow: hidden; border-radius: var(--radius-card) var(--radius-card) 0 0;">
                                @if ($cover)
                                    <x-public.responsive-image
                                        :photo="$cover"
                                        context="card"
                                        :alt="$cover->alt_text"
                                        class="w-100 h-100"
                                        style="position: absolute; top: 0; left: 0; object-fit: cover;"
                                    />
                                @else
                                    <div style="background: var(--color-surface-soft); position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-image fa-3x" aria-hidden="true" style="color: var(--color-text-muted); opacity: .3;"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="public-card__body">
                                <h3 class="public-card__title mb-1">{{ $album->title }}</h3>
                                @if ($album->description)
                                    <p class="public-card__text mb-1">{{ Str::limit($album->description, 100) }}</p>
                                @endif
                                <div class="public-card__meta">
                                    <span>
                                        <i class="fas fa-image me-1" aria-hidden="true"></i>
                                        {{ $album->photos_count }} foto
                                    </span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        @if ($albums->hasPages())
            <div class="mt-4 public-pagination">
                {{ $albums->links() }}
            </div>
        @endif
    @else
        <x-public.empty-state
            icon="fas fa-images"
            title="Galeri foto belum tersedia"
            message="Foto kegiatan sekolah akan tampil di sini setelah dipublikasikan."
        />
    @endif
@endsection
