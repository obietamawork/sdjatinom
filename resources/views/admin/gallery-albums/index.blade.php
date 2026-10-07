@extends('layouts.admin')

@section('title', 'Album Galeri')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Album Galeri</h1>
            <p class="text-muted small mb-0">Kelola album foto dan video</p>
        </div>
        <a href="{{ route('admin.gallery-albums.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Album
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.gallery-albums.index') }}" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari judul atau slug..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label small fw-medium">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draf</option>
                        <option value="published" @selected(request('status') === 'published')>Terbit</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="is_featured" class="form-label small fw-medium">Featured</label>
                    <select id="is_featured" name="is_featured" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_featured') === '1')>Featured</option>
                        <option value="0" @selected(request('is_featured') === '0')>Non Featured</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-search me-1" aria-hidden="true"></i>
                        Cari
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Albums Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($albums->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Cover</th>
                                <th>Judul</th>
                                <th>Status</th>
                                <th>Foto</th>
                                <th>Featured</th>
                                <th>Urutan</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($albums as $album)
                                <tr>
                                    <td class="ps-3" style="width: 60px;">
                                        @php $cover = $album->coverPhoto(); @endphp
                                        @if ($cover)
                                            <img src="{{ $cover->thumbnailUrl() }}"
                                                 alt="{{ $cover->alt_text }}"
                                                 class="img-thumbnail"
                                                 style="width: 50px; height: 50px; object-fit: cover;">
                                        @else
                                            <div class="bg-light d-flex align-items-center justify-content-center"
                                                 style="width: 50px; height: 50px; border-radius: 4px;">
                                                <i class="fas fa-image text-muted" aria-hidden="true"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="fw-medium">
                                        {{ Str::limit($album->title, 50) }}
                                        <br>
                                        <small class="text-muted"><code>{{ $album->slug }}</code></small>
                                    </td>
                                    <td>
                                        @if ($album->status === \App\Enums\GalleryAlbumStatus::Published)
                                            <span class="badge bg-success">Terbit</span>
                                        @else
                                            <span class="badge bg-secondary">Draf</span>
                                        @endif
                                    </td>
                                    <td>{{ $album->photos_count ?? $album->photosCount() }}</td>
                                    <td>
                                        @if ($album->is_featured)
                                            <i class="fas fa-star text-warning" aria-hidden="true"></i>
                                        @else
                                            <span class="text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td>{{ $album->sort_order }}</td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.gallery-albums.photos.index', $album) }}"
                                           class="btn btn-sm btn-outline-info me-1"
                                           title="Kelola Foto"
                                           aria-label="Kelola Foto {{ $album->title }}">
                                            <i class="fas fa-images" aria-hidden="true"></i>
                                        </a>
                                        <a href="{{ route('admin.gallery-albums.edit', $album) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit"
                                           aria-label="Edit {{ $album->title }}">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                        </a>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Hapus"
                                                aria-label="Hapus {{ $album->title }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal-{{ $album->id }}">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-images fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">
                        @if (request()->hasAny(['search', 'status', 'is_featured']))
                            Tidak ada album yang sesuai dengan filter.
                        @else
                            Belum ada album galeri.
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>

    {{-- Pagination --}}
    @if ($albums->hasPages())
        <div class="mt-3">
            {{ $albums->links() }}
        </div>
    @endif

    {{-- Delete Modals --}}
    @foreach ($albums as $album)
        <div class="modal fade" id="deleteModal-{{ $album->id }}" tabindex="-1"
             aria-labelledby="deleteModalLabel-{{ $album->id }}" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteModalLabel-{{ $album->id }}">Konfirmasi Hapus</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p>Apakah Anda yakin ingin menghapus album <strong>{{ $album->title }}</strong>?</p>
                        @if (($album->photos_count ?? $album->photosCount()) > 0)
                            <div class="alert alert-warning mb-0">
                                <i class="fas fa-exclamation-triangle me-1" aria-hidden="true"></i>
                                Album ini memiliki {{ $album->photos_count ?? $album->photosCount() }} foto.
                                Hapus semua foto terlebih dahulu sebelum menghapus album.
                            </div>
                        @else
                            <p class="text-muted mb-0">Tindakan ini tidak dapat dibatalkan.</p>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        @if (($album->photos_count ?? $album->photosCount()) === 0)
                            <form method="POST" action="{{ route('admin.gallery-albums.destroy', $album) }}" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">Hapus</button>
                            </form>
                        @else
                            <button type="button" class="btn btn-secondary" disabled>Hapus</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection