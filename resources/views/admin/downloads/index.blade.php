@extends('layouts.admin')

@section('title', 'Unduhan')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Unduhan</h1>
            <p class="text-muted small mb-0">Kelola dokumen publik yang dapat diunduh</p>
        </div>
        <a href="{{ route('admin.downloads.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Unduhan
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.downloads.index') }}" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari judul, slug, atau nama file..."
                           value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <label for="category" class="form-label small fw-medium">Kategori</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\DownloadCategory::cases() as $dc)
                            <option value="{{ $dc->value }}" @selected(request('category') === $dc->value)>
                                {{ $dc->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="status" class="form-label small fw-medium">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draf</option>
                        <option value="published" @selected(request('status') === 'published')>Terbit</option>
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

    {{-- Downloads Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($downloads->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Judul</th>
                                <th>Kategori</th>
                                <th>File</th>
                                <th>Ukuran</th>
                                <th>Unduhan</th>
                                <th>Status</th>
                                <th>Penulis</th>
                                <th>Dipublikasi</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($downloads as $download)
                                <tr>
                                    <td class="ps-3 fw-medium">
                                        {{ $download->title }}
                                        <br>
                                        <small class="text-muted"><code>{{ $download->slug }}</code></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            {{ $download->category->label() }}
                                        </span>
                                    </td>
                                    <td class="small text-muted" title="{{ $download->original_name }}">
                                        <i class="fas fa-file me-1" aria-hidden="true"></i>
                                        {{ Str::limit($download->original_name, 25) }}
                                        <br>
                                        <code>.{{ $download->extension }}</code>
                                    </td>
                                    <td class="small text-muted">
                                        {{ $download->formattedSize() }}
                                    </td>
                                    <td class="small text-muted">
                                        {{ number_format($download->download_count) }}
                                    </td>
                                    <td>
                                        @if ($download->status === \App\Enums\DownloadStatus::Published)
                                            <span class="badge bg-success">Terbit</span>
                                        @else
                                            <span class="badge bg-secondary">Draf</span>
                                        @endif
                                    </td>
                                    <td class="small">
                                        {{ $download->author?->name ?? '-' }}
                                    </td>
                                    <td class="small text-muted">
                                        @if ($download->published_at)
                                            {{ $download->published_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.downloads.edit', $download) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit unduhan">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                            <span class="visually-hidden">Edit</span>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                title="Hapus unduhan"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal-download-{{ $download->id }}">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                            <span class="visually-hidden">Hapus</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-3 py-3 border-top">
                    {{ $downloads->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-download fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">
                        @if (request('search') || request('category') || request('status'))
                            Tidak ada unduhan yang sesuai dengan pencarian.
                        @else
                            Belum ada data unduhan. Silakan tambah unduhan baru.
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>

    @foreach ($downloads as $download)
        <x-admin.delete-modal
            id="download-{{ $download->id }}"
            :route="route('admin.downloads.destroy', $download)"
            label="{{ $download->title }}"
            noun="unduhan"
            note="File dokumen juga akan dihapus dari penyimpanan."
        />
    @endforeach
@endsection