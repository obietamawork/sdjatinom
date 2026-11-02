@extends('layouts.admin')

@section('title', 'Halaman')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Halaman</h1>
            <p class="text-muted small mb-0">Kelola halaman statis sekolah</p>
        </div>
        <a href="{{ route('admin.pages.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Halaman
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.pages.index') }}" class="row g-3">
                <div class="col-md-6">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari judul atau slug..." value="{{ old('search', $search) }}">
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label small fw-medium">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="draft" @selected(old('status', $status) === 'draft')>Draf</option>
                        <option value="published" @selected(old('status', $status) === 'published')>Terbit</option>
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

    {{-- Pages Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($pages->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Judul</th>
                                <th>Slug</th>
                                <th>Status</th>
                                <th>Navigasi</th>
                                <th>Terakhir Diperbarui</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pages as $page)
                                <tr>
                                    <td class="ps-3 fw-medium">{{ $page->title }}</td>
                                    <td>
                                        @if ($page->isPubliclyVisible())
                                            <code>/halaman/{{ $page->slug }}</code>
                                            <div class="small"><a href="{{ route('pages.show', $page) }}" target="_blank" rel="noopener">{{ route('pages.show', $page) }}</a></div>
                                        @else
                                            <span class="text-muted">{{ $page->slug }}</span>
                                            <div class="small text-muted">
                                                <i class="fas fa-lock me-1" aria-hidden="true"></i>URL publik aktif setelah halaman diterbitkan.
                                                <a href="{{ route('admin.pages.preview', $page) }}" target="_blank" rel="noopener">Pratinjau</a>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($page->status === \App\Enums\PageStatus::Published && $page->published_at?->isPast())
                                            <span class="badge bg-success">Terbit</span>
                                        @else
                                            <span class="badge bg-secondary">Draf</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($page->show_in_navigation)
                                            <span class="badge bg-info">
                                                <i class="fas fa-check me-1" aria-hidden="true"></i>Ya
                                            </span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-muted small">
                                        {{ $page->updated_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm') }}
                                    </td>
                                    <td class="text-end pe-3">
                                        @if ($page->isPubliclyVisible())
                                            <a href="{{ route('pages.show', $page) }}" target="_blank" rel="noopener"
                                               class="btn btn-sm btn-outline-success me-1" title="Lihat halaman publik">
                                                <i class="fas fa-up-right-from-square" aria-hidden="true"></i>
                                                <span class="visually-hidden">Lihat di situs</span>
                                            </a>
                                        @else
                                            <a href="{{ route('admin.pages.preview', $page) }}" target="_blank" rel="noopener"
                                               class="btn btn-sm btn-outline-secondary me-1" title="Pratinjau (belum terbit)">
                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                                <span class="visually-hidden">Pratinjau</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.pages.edit', $page) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit halaman">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                            <span class="visually-hidden">Edit</span>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                title="Hapus halaman"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal-page-{{ $page->id }}">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                            <span class="visually-hidden">Hapus</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="p-3 border-top">
                    {{ $pages->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-file-lines fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">
                        @if ($search || $status)
                            Tidak ada halaman yang sesuai dengan pencarian.
                        @else
                            Belum ada halaman. Silakan tambah halaman baru.
                        @endif
                    </p>
                    @if (! $search && ! $status)
                        <a href="{{ route('admin.pages.create') }}" class="btn btn-primary mt-3">
                            <i class="fas fa-plus me-1" aria-hidden="true"></i>
                            Tambah Halaman
                        </a>
                    @else
                        <a href="{{ route('admin.pages.index') }}" class="btn btn-outline-secondary mt-3">
                            <i class="fas fa-times me-1" aria-hidden="true"></i>
                            Reset Filter
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @foreach ($pages as $page)
        <x-admin.delete-modal
            id="page-{{ $page->id }}"
            :route="route('admin.pages.destroy', $page)"
            label="{{ $page->title }}"
            noun="halaman"
        />
    @endforeach
@endsection
