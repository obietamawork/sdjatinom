@extends('layouts.admin')

@section('title', 'Prestasi — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Prestasi</h1>
            <p class="text-muted small mb-0">Kelola data prestasi sekolah, siswa, guru, dan tim</p>
        </div>
        <a href="{{ route('admin.achievements.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Prestasi
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.achievements.index') }}" class="row g-3">
                <div class="col-md-3">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari judul, slug, penerima, penyelenggara..."
                           value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <label for="category" class="form-label small fw-medium">Kategori</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\AchievementCategory::cases() as $ac)
                            <option value="{{ $ac->value }}" @selected(request('category') === $ac->value)>
                                {{ $ac->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="level" class="form-label small fw-medium">Tingkat</label>
                    <select id="level" name="level" class="form-select">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\AchievementLevel::cases() as $al)
                            <option value="{{ $al->value }}" @selected(request('level') === $al->value)>
                                {{ $al->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="recipient_type" class="form-label small fw-medium">Penerima</label>
                    <select id="recipient_type" name="recipient_type" class="form-select">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\AchievementRecipientType::cases() as $art)
                            <option value="{{ $art->value }}" @selected(request('recipient_type') === $art->value)>
                                {{ $art->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label for="status" class="form-label small fw-medium">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draf</option>
                        <option value="published" @selected(request('status') === 'published')>Terbit</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label for="is_featured" class="form-label small fw-medium">Featured</label>
                    <select id="is_featured" name="is_featured" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_featured') === '1')>Ya</option>
                        <option value="0" @selected(request('is_featured') === '0')>Tidak</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label for="is_public" class="form-label small fw-medium">Publik</label>
                    <select id="is_public" name="is_public" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_public') === '1')>Ya</option>
                        <option value="0" @selected(request('is_public') === '0')>Tidak</option>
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

    {{-- Achievements Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($achievements->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Judul</th>
                                <th>Kategori</th>
                                <th>Tingkat</th>
                                <th>Penerima</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Featured</th>
                                <th>Publik</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($achievements as $achievement)
                                <tr>
                                    <td class="ps-3 fw-medium">
                                        {{ $achievement->title }}
                                        <br>
                                        <small class="text-muted"><code>{{ $achievement->slug }}</code></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            {{ $achievement->category->label() }}
                                        </span>
                                    </td>
                                    <td>
                                        @php
                                            $levelBadge = match ($achievement->level->value) {
                                                'international' => 'bg-danger',
                                                'national' => 'bg-warning text-dark',
                                                'province' => 'bg-info',
                                                'district' => 'bg-primary',
                                                'subdistrict' => 'bg-success',
                                                'school' => 'bg-secondary',
                                                default => 'bg-secondary',
                                            };
                                        @endphp
                                        <span class="badge {{ $levelBadge }}">
                                            {{ $achievement->level->label() }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-dark">
                                            {{ $achievement->recipient_type->label() }}
                                        </span>
                                        @if ($achievement->show_recipient_name && $achievement->recipient_name)
                                            <br><small class="text-muted">{{ $achievement->recipient_name }}</small>
                                        @endif
                                    </td>
                                    <td class="small text-muted">
                                        {{ $achievement->achievement_date->isoFormat('D MMM YYYY') }}
                                    </td>
                                    <td>
                                        @if ($achievement->status === \App\Enums\AchievementStatus::Published)
                                            <span class="badge bg-success">Terbit</span>
                                        @else
                                            <span class="badge bg-secondary">Draf</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($achievement->is_featured)
                                            <i class="fas fa-star text-warning" aria-hidden="true" title="Featured"></i>
                                        @else
                                            <i class="far fa-star text-muted" aria-hidden="true" title="Tidak featured"></i>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($achievement->is_public)
                                            <i class="fas fa-eye text-success" aria-hidden="true" title="Ditampilkan"></i>
                                        @else
                                            <i class="fas fa-eye-slash text-muted" aria-hidden="true" title="Disembunyikan"></i>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.achievements.edit', $achievement) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit prestasi">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                            <span class="visually-hidden">Edit</span>
                                        </a>
                                        <form action="{{ route('admin.achievements.destroy', $achievement) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus prestasi «{{ $achievement->title }}»?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Hapus prestasi">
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
                    {{ $achievements->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-trophy fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">
                        @if (request('search') || request('category') || request('level') || request('recipient_type') || request('status') || request('is_featured') !== null || request('is_public') !== null)
                            Tidak ada prestasi yang sesuai dengan pencarian.
                        @else
                            Belum ada data prestasi. Silakan tambah prestasi baru.
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>
@endsection