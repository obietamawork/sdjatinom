@extends('layouts.admin')

@section('title', 'Carousel Beranda - Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Carousel Beranda</h1>
            <p class="text-muted small mb-0">Kelola foto highlight yang tampil pada hero beranda. Ini terpisah dari galeri foto.</p>
        </div>
        <a href="{{ route('admin.hero-slides.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Slide
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.hero-slides.index') }}" class="row g-3">
                <div class="col-md-6">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari judul atau subjudul..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <label for="is_active" class="form-label small fw-medium">Status</label>
                    <select id="is_active" name="is_active" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_active') === '1')>Aktif</option>
                        <option value="0" @selected(request('is_active') === '0')>Nonaktif</option>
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

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($slides->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Gambar</th>
                                <th>Judul</th>
                                <th>Status</th>
                                <th>Urutan</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($slides as $slide)
                                <tr>
                                    <td class="ps-3" style="width: 160px;">
                                        <img src="{{ $slide->thumbnailUrl() }}"
                                             alt="{{ $slide->imageAltText($slide->title) }}"
                                             class="rounded"
                                             style="width: 132px; height: 74px; object-fit: cover;">
                                    </td>
                                    <td>
                                        <strong>{{ Str::limit($slide->title, 60) }}</strong>
                                        @if ($slide->subtitle)
                                            <div class="small text-muted">{{ Str::limit($slide->subtitle, 90) }}</div>
                                        @endif
                                        @if ($slide->button_label && $slide->button_url)
                                            <div class="small text-muted">
                                                <i class="fas fa-link me-1" aria-hidden="true"></i>
                                                {{ $slide->button_label }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($slide->is_active)
                                            <span class="badge bg-success">Aktif</span>
                                        @else
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td>{{ $slide->sort_order }}</td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.hero-slides.edit', $slide) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                        </a>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Hapus"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal-{{ $slide->id }}">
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
                    <i class="fas fa-image fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">
                        @if (request()->hasAny(['search', 'is_active']))
                            Tidak ada slide yang sesuai dengan filter.
                        @else
                            Belum ada slide carousel beranda.
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>

    @if ($slides->hasPages())
        <div class="mt-3">
            {{ $slides->links() }}
        </div>
    @endif

    @foreach ($slides as $slide)
        <div class="modal fade" id="deleteModal-{{ $slide->id }}" tabindex="-1"
             aria-labelledby="deleteModalLabel-{{ $slide->id }}" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteModalLabel-{{ $slide->id }}">Konfirmasi Hapus</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p>Apakah Anda yakin ingin menghapus slide <strong>{{ $slide->title }}</strong>?</p>
                        <p class="text-muted small mb-0">File gambar slide juga akan dihapus dari penyimpanan.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <form method="POST" action="{{ route('admin.hero-slides.destroy', $slide) }}" class="d-inline">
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
