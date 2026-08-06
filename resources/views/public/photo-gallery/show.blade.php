@extends('layouts.public')

@section('title', $galleryAlbum->title . ' — Galeri Foto — ' . config('app.name'))
@section('meta_description', $galleryAlbum->description ?? 'Galeri foto ' . $galleryAlbum->title)

@section('content')
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('photo-gallery.index') }}">Galeri Foto</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $galleryAlbum->title }}</li>
        </ol>
    </nav>

    <div class="mb-4">
        <h1 class="h2 fw-bold mb-2">{{ $galleryAlbum->title }}</h1>
        @if ($galleryAlbum->description)
            <p class="text-muted">{{ $galleryAlbum->description }}</p>
        @endif
    </div>

    @if ($photos->count() > 0)
        <div class="row g-3">
            @foreach ($photos as $photo)
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card shadow-sm border-0 h-100">
                        <button type="button"
                                class="btn p-0 border-0 text-start h-100"
                                data-bs-toggle="modal"
                                data-bs-target="#photoModal"
                                data-photo-url="{{ $photo->imageUrl() }}"
                                data-photo-alt="{{ e($photo->alt_text) }}"
                                data-photo-caption="{{ e($photo->caption ?? '') }}"
                                style="background: none;"
                                aria-label="{{ $photo->alt_text }}">
                            <div style="position: relative; padding-top: 75%; overflow: hidden; border-radius: 12px 12px 0 0;">
                                <img src="{{ $photo->thumbnailUrl() }}"
                                     alt="{{ $photo->alt_text }}"
                                     class="card-img-top"
                                     loading="lazy"
                                     style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            <div class="card-body p-2">
                                @if ($photo->caption)
                                    <p class="small text-muted mb-0">{{ Str::limit($photo->caption, 80) }}</p>
                                @endif
                            </div>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($photos->hasPages())
            <div class="mt-4">
                {{ $photos->links() }}
            </div>
        @endif
    @else
        <div class="text-center py-5">
            <i class="fas fa-image fa-3x text-muted mb-3" aria-hidden="true"></i>
            <p class="text-muted">Belum ada foto dalam album ini.</p>
        </div>
    @endif

    {{-- Photo Modal --}}
    <div class="modal fade" id="photoModal" tabindex="-1" aria-labelledby="photoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0">
                <div class="modal-header border-0">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center p-0">
                    <img id="modalImage" src="" alt="" class="img-fluid" style="max-height: 80vh;">
                </div>
                <div class="modal-footer border-0 justify-content-center">
                    <p id="modalCaption" class="text-muted small mb-0"></p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const photoModal = document.getElementById('photoModal');
    if (!photoModal) return;

    const modalImage = document.getElementById('modalImage');
    const modalCaption = document.getElementById('modalCaption');

    photoModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (!button) return;

        const photoUrl = button.getAttribute('data-photo-url');
        const photoAlt = button.getAttribute('data-photo-alt');
        const photoCaption = button.getAttribute('data-photo-caption');

        modalImage.src = photoUrl;
        modalImage.alt = photoAlt;
        modalCaption.textContent = photoCaption || '';
    });

    photoModal.addEventListener('hidden.bs.modal', function () {
        modalImage.src = '';
        modalImage.alt = '';
        modalCaption.textContent = '';
    });
});
</script>
@endpush