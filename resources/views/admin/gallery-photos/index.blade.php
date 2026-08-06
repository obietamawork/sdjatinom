@extends('layouts.admin')

@section('title', 'Foto — ' . $galleryAlbum->title . ' — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Foto: {{ Str::limit($galleryAlbum->title, 50) }}</h1>
            <p class="text-muted small mb-0">Kelola foto dalam album ini</p>
        </div>
        <div>
            <a href="{{ route('admin.gallery-albums.index') }}" class="btn btn-outline-secondary btn-sm me-2">
                <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
                Kembali ke Album
            </a>
            <a href="{{ route('admin.gallery-albums.photos.create', $galleryAlbum) }}" class="btn btn-primary">
                <i class="fas fa-plus me-1" aria-hidden="true"></i>
                Tambah Foto
            </a>
        </div>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.gallery-albums.photos.index', $galleryAlbum) }}" class="row g-3">
                <div class="col-md-6">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari judul atau teks alternatif..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <label for="is_public" class="form-label small fw-medium">Publik</label>
                    <select id="is_public" name="is_public" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_public') === '1')>Publik</option>
                        <option value="0" @selected(request('is_public') === '0')>Non Publik</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-search me-1" aria-hidden="true"></i>
                        Cari
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Photos Grid --}}
    @if ($photos->count() > 0)
        <div class="row g-3">
            @foreach ($photos as $photo)
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div style="position: relative; padding-top: 75%; overflow: hidden; border-radius: 12px 12px 0 0;">
                            <img src="{{ $photo->thumbnailUrl() }}"
                                 alt="{{ $photo->alt_text }}"
                                 class="card-img-top"
                                 style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;">
                            @if ($photo->is_cover)
                                <span class="badge bg-warning text-dark position-absolute top-0 start-0 m-2">
                                    <i class="fas fa-star me-1" aria-hidden="true"></i>Cover
                                </span>
                            @endif
                            @if (!$photo->is_public)
                                <span class="badge bg-secondary position-absolute top-0 end-0 m-2">
                                    <i class="fas fa-eye-slash me-1" aria-hidden="true"></i>Private
                                </span>
                            @endif
                        </div>
                        <div class="card-body p-2">
                            <p class="card-text small mb-1">
                                <strong>{{ $photo->title ?? '(tanpa judul)' }}</strong>
                            </p>
                            <p class="card-text small text-muted mb-1">
                                {{ Str::limit($photo->alt_text, 60) }}
                            </p>
                            <p class="card-text small text-muted mb-2">
                                Urutan: {{ $photo->sort_order }}
                                &middot; {{ $photo->width }}×{{ $photo->height }}
                            </p>
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.gallery-albums.photos.edit', [$galleryAlbum, $photo]) }}"
                                   class="btn btn-sm btn-outline-primary flex-fill">
                                    <i class="fas fa-edit" aria-hidden="true"></i> Edit
                                </a>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger flex-fill"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deletePhotoModal-{{ $photo->id }}">
                                    <i class="fas fa-trash" aria-hidden="true"></i> Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Delete Modal --}}
                <div class="modal fade" id="deletePhotoModal-{{ $photo->id }}" tabindex="-1"
                     aria-labelledby="deletePhotoModalLabel-{{ $photo->id }}" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="deletePhotoModalLabel-{{ $photo->id }}">Konfirmasi Hapus</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <p>Apakah Anda yakin ingin menghapus foto ini?</p>
                                <p class="text-muted small mb-0">Tindakan ini tidak dapat dibatalkan. File gambar akan dihapus secara permanen.</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <form method="POST" action="{{ route('admin.gallery-albums.photos.destroy', [$galleryAlbum, $photo]) }}" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Pagination --}}
        @if ($photos->hasPages())
            <div class="mt-3">
                {{ $photos->links() }}
            </div>
        @endif
    @else
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
                <i class="fas fa-image fa-3x text-muted mb-3" aria-hidden="true"></i>
                <p class="text-muted mb-0">
                    @if (request()->hasAny(['search', 'is_public']))
                        Tidak ada foto yang sesuai dengan filter.
                    @else
                        Belum ada foto dalam album ini.
                    @endif
                </p>
                @if (!request()->hasAny(['search', 'is_public']))
                    <a href="{{ route('admin.gallery-albums.photos.create', $galleryAlbum) }}" class="btn btn-primary mt-3">
                        <i class="fas fa-plus me-1" aria-hidden="true"></i>
                        Tambah Foto Pertama
                    </a>
                @endif
            </div>
        </div>
    @endif
@endsection