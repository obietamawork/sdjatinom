@extends('layouts.admin')

@section('title', 'Pengumuman — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Pengumuman</h1>
            <p class="text-muted small mb-0">Kelola pengumuman sekolah</p>
        </div>
        <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Pengumuman
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.announcements.index') }}" class="row g-3">
                <div class="col-md-3">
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
                    <label for="period" class="form-label small fw-medium">Periode</label>
                    <select id="period" name="period" class="form-select">
                        <option value="">Semua</option>
                        <option value="scheduled" @selected(request('period') === 'scheduled')>Terjadwal</option>
                        <option value="active" @selected(request('period') === 'active')>Aktif</option>
                        <option value="expired" @selected(request('period') === 'expired')>Berakhir</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="is_pinned" class="form-label small fw-medium">Pinned</label>
                    <select id="is_pinned" name="is_pinned" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_pinned') === '1')>Pinned</option>
                        <option value="0" @selected(request('is_pinned') === '0')>Non Pinned</option>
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

    {{-- Announcements Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($announcements->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Judul</th>
                                <th>Status</th>
                                <th>Periode</th>
                                <th>Pinned</th>
                                <th>Mulai</th>
                                <th>Selesai</th>
                                <th>Penulis</th>
                                <th>Diperbarui</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($announcements as $announcement)
                                <tr>
                                    <td class="ps-3 fw-medium">
                                        {{ Str::limit($announcement->title, 50) }}
                                        <br>
                                        <small class="text-muted"><code>{{ $announcement->slug }}</code></small>
                                    </td>
                                    <td>
                                        @if ($announcement->status === \App\Enums\AnnouncementStatus::Published)
                                            <span class="badge bg-success">Terbit</span>
                                        @else
                                            <span class="badge bg-secondary">Draf</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $displayStatus = $announcement->displayStatus();
                                            $badgeClass = match ($displayStatus) {
                                                'Aktif' => 'bg-success',
                                                'Terjadwal' => 'bg-info',
                                                'Berakhir' => 'bg-warning text-dark',
                                                default => 'bg-secondary',
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }}">{{ $displayStatus }}</span>
                                    </td>
                                    <td>
                                        @if ($announcement->is_pinned)
                                            <i class="fas fa-thumbtack text-primary" aria-hidden="true" title="Pinned"></i>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">
                                        {{ $announcement->starts_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') ?? '—' }}
                                    </td>
                                    <td class="small text-muted">
                                        {{ $announcement->ends_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') ?? '—' }}
                                    </td>
                                    <td class="small">{{ $announcement->author?->name ?? '—' }}</td>
                                    <td class="small text-muted">
                                        {{ $announcement->updated_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.announcements.edit', $announcement) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit pengumuman">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                            <span class="visually-hidden">Edit</span>
                                        </a>
                                        <form action="{{ route('admin.announcements.destroy', $announcement) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengumuman «{{ $announcement->title }}»?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Hapus pengumuman">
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
                    {{ $announcements->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-bullhorn fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">
                        @if (request('search') || request('status') || request('period') || request('is_pinned'))
                            Tidak ada pengumuman yang sesuai dengan pencarian.
                        @else
                            Belum ada pengumuman. Silakan tambah pengumuman baru.
                        @endif
                    </p>
                    @if (! request('search') && ! request('status') && ! request('period') && ! request('is_pinned'))
                        <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary mt-3">
                            <i class="fas fa-plus me-1" aria-hidden="true"></i>
                            Tambah Pengumuman
                        </a>
                    @else
                        <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary mt-3">
                            <i class="fas fa-times me-1" aria-hidden="true"></i>
                            Reset Filter
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection
