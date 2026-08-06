@extends('layouts.admin')

@section('title', 'Berita — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Berita</h1>
            <p class="text-muted small mb-0">Kelola berita sekolah</p>
        </div>
        <a href="{{ route('admin.posts.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Berita
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.posts.index') }}" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari judul atau slug..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <label for="status" class="form-label small fw-medium">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draf</option>
                        <option value="published" @selected(request('status') === 'published')>Terbit</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="category_id" class="form-label small fw-medium">Kategori</label>
                    <select id="category_id" name="category_id" class="form-select">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) request('category_id') === $cat->id)>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="is_featured" class="form-label small fw-medium">Unggulan</label>
                    <select id="is_featured" name="is_featured" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_featured') === '1')>Unggulan</option>
                        <option value="0" @selected(request('is_featured') === '0')>Non Unggulan</option>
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

    {{-- Posts Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($posts->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Judul</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th>Unggulan</th>
                                <th>Penulis</th>
                                <th>Publikasi</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($posts as $post)
                                <tr>
                                    <td class="ps-3 fw-medium">
                                        {{ Str::limit($post->title, 50) }}
                                        <br>
                                        <small class="text-muted"><code>{{ $post->slug }}</code></small>
                                    </td>
                                    <td>
                                        @if ($post->category)
                                            <span class="badge bg-secondary">{{ $post->category->name }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($post->status === \App\Enums\PostStatus::Published && $post->published_at?->isPast())
                                            <span class="badge bg-success">Terbit</span>
                                        @else
                                            <span class="badge bg-secondary">Draf</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($post->is_featured)
                                            <i class="fas fa-star text-warning" aria-hidden="true" title="Unggulan"></i>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ $post->author?->name ?? '—' }}</td>
                                    <td class="small text-muted">
                                        @if ($post->published_at)
                                            {{ $post->published_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.posts.edit', $post) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit berita">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                            <span class="visually-hidden">Edit</span>
                                        </a>
                                        <form action="{{ route('admin.posts.destroy', $post) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus berita «{{ $post->title }}»?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Hapus berita">
                                                <i class="fas fa-trash" aria-hidden="true"></i>
                                                <span class="visually-hidden">Hapus</span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-3 py-3 border-top">
                    {{ $posts->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-newspaper fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">Belum ada berita.</p>
                    <a href="{{ route('admin.posts.create') }}" class="btn btn-primary mt-3">
                        <i class="fas fa-plus me-1" aria-hidden="true"></i>
                        Tambah Berita
                    </a>
                </div>
            @endif
        </div>
    </div>
@endsection