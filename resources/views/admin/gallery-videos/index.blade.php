@extends('layouts.admin')

@section('title', 'Video Galeri — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Video Galeri</h1>
            <p class="text-muted small mb-0">Kelola video YouTube</p>
        </div>
        <a href="{{ route('admin.gallery-videos.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Video
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.gallery-videos.index') }}" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari judul atau ID video..." value="{{ request('search') }}">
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

    {{-- Videos Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($videos->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Judul</th>
                                <th>ID YouTube</th>
                                <th>Status</th>
                                <th>Featured</th>
                                <th>Terbit</th>
                                <th>Urutan</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($videos as $video)
                                <tr>
                                    <td class="ps-3 fw-medium">
                                        {{ Str::limit($video->title, 50) }}
                                        <br>
                                        <small class="text-muted"><code>{{ $video->slug }}</code></small>
                                    </td>
                                    <td>
                                        <code>{{ $video->youtube_id }}</code>
                                    </td>
                                    <td>
                                        @if ($video->status === \App\Enums\GalleryVideoStatus::Published)
                                            <span class="badge bg-success">Terbit</span>
                                        @else
                                            <span class="badge bg-secondary">Draf</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($video->is_featured)
                                            <i class="fas fa-star text-warning" aria-hidden="true"></i>
                                        @else
                                            <span class="text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($video->published_at)
                                            {{ $video->published_at->timezone('Asia/Jakarta')->format('d M Y') }}
                                        @else
                                            <span class="text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td>{{ $video->sort_order }}</td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.gallery-videos.edit', $video) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                        </a>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Hapus"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal-{{ $video->id }}">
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
                    <i class="fas fa-video fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">
                        @if (request()->hasAny(['search', 'status', 'is_featured']))
                            Tidak ada video yang sesuai dengan filter.
                        @else
                            Belum ada video galeri.
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>

    {{-- Pagination --}}
    @if ($videos->hasPages())
        <div class="mt-3">
            {{ $videos->links() }}
        </div>
    @endif

    {{-- Delete Modals --}}
    @foreach ($videos as $video)
        <div class="modal fade" id="deleteModal-{{ $video->id }}" tabindex="-1"
             aria-labelledby="deleteModalLabel-{{ $video->id }}" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteModalLabel-{{ $video->id }}">Konfirmasi Hapus</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p>Apakah Anda yakin ingin menghapus video <strong>{{ $video->title }}</strong>?</p>
                        <p class="text-muted small mb-0">Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <form method="POST" action="{{ route('admin.gallery-videos.destroy', $video) }}" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection