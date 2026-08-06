@extends('layouts.admin')

@section('title', 'Fasilitas — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Fasilitas</h1>
            <p class="text-muted small mb-0">Kelola data sarana dan prasarana sekolah</p>
        </div>
        <a href="{{ route('admin.facilities.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Fasilitas
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.facilities.index') }}" class="row g-3">
                <div class="col-md-3">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari nama, slug, lokasi, atau ringkasan..."
                           value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <label for="type" class="form-label small fw-medium">Jenis</label>
                    <select id="type" name="type" class="form-select">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\FacilityType::cases() as $ft)
                            <option value="{{ $ft->value }}" @selected(request('type') === $ft->value)>
                                {{ $ft->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="condition" class="form-label small fw-medium">Kondisi</label>
                    <select id="condition" name="condition" class="form-select">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\FacilityCondition::cases() as $fc)
                            <option value="{{ $fc->value }}" @selected(request('condition') === $fc->value)>
                                {{ $fc->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label for="is_active" class="form-label small fw-medium">Aktif</label>
                    <select id="is_active" name="is_active" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_active') === '1')>Ya</option>
                        <option value="0" @selected(request('is_active') === '0')>Tidak</option>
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
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-search me-1" aria-hidden="true"></i>
                        Cari
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Facilities Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($facilities->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Nama</th>
                                <th>Jenis</th>
                                <th>Lokasi</th>
                                <th>Jml</th>
                                <th>Kondisi</th>
                                <th>Aktif</th>
                                <th>Publik</th>
                                <th>Urutan</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($facilities as $facility)
                                <tr>
                                    <td class="ps-3 fw-medium">
                                        {{ $facility->name }}
                                        <br>
                                        <small class="text-muted"><code>{{ $facility->slug }}</code></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            {{ $facility->type->label() }}
                                        </span>
                                    </td>
                                    <td class="small">{{ $facility->location ?? '—' }}</td>
                                    <td class="small text-muted">{{ $facility->quantity ?? '—' }}</td>
                                    <td>
                                        @php
                                            $conditionBadge = match ($facility->condition->value) {
                                                'good' => 'bg-success',
                                                'fair' => 'bg-warning text-dark',
                                                'needs_attention' => 'bg-danger',
                                                default => 'bg-secondary',
                                            };
                                        @endphp
                                        <span class="badge {{ $conditionBadge }}">
                                            {{ $facility->condition->label() }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($facility->is_active)
                                            <i class="fas fa-check-circle text-success" aria-hidden="true" title="Aktif"></i>
                                        @else
                                            <i class="fas fa-times-circle text-danger" aria-hidden="true" title="Nonaktif"></i>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($facility->is_public)
                                            <i class="fas fa-eye text-success" aria-hidden="true" title="Ditampilkan"></i>
                                        @else
                                            <i class="fas fa-eye-slash text-muted" aria-hidden="true" title="Disembunyikan"></i>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $facility->sort_order }}</td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.facilities.edit', $facility) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit fasilitas">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                            <span class="visually-hidden">Edit</span>
                                        </a>
                                        <form action="{{ route('admin.facilities.destroy', $facility) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus fasilitas «{{ $facility->name }}»?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Hapus fasilitas">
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
                    {{ $facilities->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-building fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">
                        @if (request('search') || request('type') || request('condition') || request('is_active') !== null || request('is_public') !== null)
                            Tidak ada fasilitas yang sesuai dengan pencarian.
                        @else
                            Belum ada data fasilitas. Silakan tambah fasilitas baru.
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>
@endsection