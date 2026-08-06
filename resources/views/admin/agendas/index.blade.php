@extends('layouts.admin')

@section('title', 'Agenda — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Agenda</h1>
            <p class="text-muted small mb-0">Kelola agenda dan kegiatan sekolah</p>
        </div>
        <a href="{{ route('admin.agendas.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Agenda
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.agendas.index') }}" class="row g-3">
                <div class="col-md-3">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari judul, slug, atau lokasi..." value="{{ request('search') }}">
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
                    <label for="time_status" class="form-label small fw-medium">Waktu</label>
                    <select id="time_status" name="time_status" class="form-select">
                        <option value="">Semua</option>
                        <option value="upcoming" @selected(request('time_status') === 'upcoming')>Akan Datang</option>
                        <option value="ongoing" @selected(request('time_status') === 'ongoing')>Sedang Berlangsung</option>
                        <option value="past" @selected(request('time_status') === 'past')>Selesai</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="is_featured" class="form-label small fw-medium">Featured</label>
                    <select id="is_featured" name="is_featured" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_featured') === '1')>Featured</option>
                        <option value="0" @selected(request('is_featured') === '0')>Non Featured</option>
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

    {{-- Agendas Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($agendas->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Judul</th>
                                <th>Status</th>
                                <th>Waktu</th>
                                <th>Mulai</th>
                                <th>Selesai</th>
                                <th>Lokasi</th>
                                <th>Featured</th>
                                <th>Penulis</th>
                                <th>Diperbarui</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($agendas as $agenda)
                                <tr>
                                    <td class="ps-3 fw-medium">
                                        {{ Str::limit($agenda->title, 50) }}
                                        <br>
                                        <small class="text-muted"><code>{{ $agenda->slug }}</code></small>
                                    </td>
                                    <td>
                                        @if ($agenda->status === \App\Enums\AgendaStatus::Published)
                                            <span class="badge bg-success">Terbit</span>
                                        @else
                                            <span class="badge bg-secondary">Draf</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $agenda->timeStatusBadgeClass() }}">
                                            {{ $agenda->timeStatus() }}
                                        </span>
                                    </td>
                                    <td class="small text-muted">
                                        {{ $agenda->starts_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') ?? '—' }}
                                    </td>
                                    <td class="small text-muted">
                                        {{ $agenda->ends_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') ?? '—' }}
                                    </td>
                                    <td class="small">{{ $agenda->location ?? '—' }}</td>
                                    <td>
                                        @if ($agenda->is_featured)
                                            <i class="fas fa-star text-warning" aria-hidden="true" title="Featured"></i>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ $agenda->author?->name ?? '—' }}</td>
                                    <td class="small text-muted">
                                        {{ $agenda->updated_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.agendas.edit', $agenda) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit agenda">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                            <span class="visually-hidden">Edit</span>
                                        </a>
                                        <form action="{{ route('admin.agendas.destroy', $agenda) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus agenda «{{ $agenda->title }}»?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Hapus agenda">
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
                    {{ $agendas->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-calendar-alt fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">
                        @if (request('search') || request('status') || request('time_status') || request('is_featured'))
                            Tidak ada agenda yang sesuai dengan pencarian.
                        @else
                            Belum ada agenda. Silakan tambah agenda baru.
                        @endif
                    </p>
                    @if (! request('search') && ! request('status') && ! request('time_status') && ! request('is_featured'))
                        <a href="{{ route('admin.agendas.create') }}" class="btn btn-primary mt-3">
                            <i class="fas fa-plus me-1" aria-hidden="true"></i>
                            Tambah Agenda
                        </a>
                    @else
                        <a href="{{ route('admin.agendas.index') }}" class="btn btn-outline-secondary mt-3">
                            <i class="fas fa-times me-1" aria-hidden="true"></i>
                            Reset Filter
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection