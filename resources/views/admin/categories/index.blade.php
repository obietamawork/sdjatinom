@php
    $isActiveOptions = [
        '' => 'Semua Status',
        '1' => 'Aktif',
        '0' => 'Nonaktif',
    ];
@endphp

@extends('layouts.admin')

@section('title', 'Kategori — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Kategori Berita</h1>
            <p class="text-muted small mb-0">Kelola kategori untuk berita sekolah</p>
        </div>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Kategori
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.categories.index') }}" class="row g-3">
                <div class="col-md-6">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari nama atau slug..." value="{{ request('search') }}">
                </div>
                <div class="col-md-4">
                    <label for="is_active" class="form-label small fw-medium">Status</label>
                    <select id="is_active" name="is_active" class="form-select">
                        @foreach ($isActiveOptions as $value => $label)
                            <option value="{{ $value }}" @selected(request('is_active') === (string) $value)>{{ $label }}</option>
                        @endforeach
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

    {{-- Categories Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($categories->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Nama</th>
                                <th>Slug</th>
                                <th>Status</th>
                                <th>Berita</th>
                                <th>Urutan</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                <tr>
                                    <td class="ps-3 fw-medium">{{ $category->name }}</td>
                                    <td><code>{{ $category->slug }}</code></td>
                                    <td>
                                        @if ($category->is_active)
                                            <span class="badge bg-success">Aktif</span>
                                        @else
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-info">{{ $category->posts_count }}</span>
                                    </td>
                                    <td>{{ $category->sort_order }}</td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.categories.edit', $category) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit kategori">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                            <span class="visually-hidden">Edit</span>
                                        </a>
                                        <form action="{{ route('admin.categories.destroy', $category) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori «{{ $category->name }}»?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Hapus kategori">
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
                    {{ $categories->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-tags fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">Belum ada kategori.</p>
                    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary mt-3">
                        <i class="fas fa-plus me-1" aria-hidden="true"></i>
                        Tambah Kategori
                    </a>
                </div>
            @endif
        </div>
    </div>
@endsection