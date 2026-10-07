@extends('layouts.admin')

@section('title', 'Periode PPDB')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 fw-bold mb-0">Periode PPDB</h1><p class="text-muted small mb-0">Atur jadwal dan informasi penerimaan peserta didik baru</p></div>
        <a href="{{ route('admin.ppdb.periods.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i> Tambah Periode</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if ($periods->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-3">Periode</th><th>Jadwal</th><th>Status</th><th>Pendaftar</th><th class="text-end pe-3">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($periods as $period)
                                <tr>
                                    <td class="ps-3"><strong>{{ $period->name }}</strong><br><small class="text-muted">Tahun Ajaran {{ $period->school_year }}</small></td>
                                    <td class="small">{{ $period->starts_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}<br><span class="text-muted">s.d. {{ $period->ends_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }} WIB</span></td>
                                    <td><span class="badge bg-{{ $period->isOpen() ? 'success' : ($period->is_active ? 'warning text-dark' : 'secondary') }}">{{ $period->timingLabel() }}</span></td>
                                    <td>{{ number_format($period->applicants_count, 0, ',', '.') }}</td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.ppdb.periods.edit', $period) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit" aria-hidden="true"></i><span class="visually-hidden">Edit {{ $period->name }}</span></a>
                                        @if ($period->applicants_count === 0)
                                            <form method="POST" action="{{ route('admin.ppdb.periods.destroy', $period) }}" class="d-inline" onsubmit="return confirm('Hapus periode PPDB ini?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fas fa-trash" aria-hidden="true"></i><span class="visually-hidden">Hapus {{ $period->name }}</span></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-3 py-3 border-top">{{ $periods->links() }}</div>
            @else
                <div class="text-center py-5"><i class="fas fa-calendar-plus fa-3x text-muted mb-3" aria-hidden="true"></i><p class="text-muted">Belum ada periode PPDB.</p><a href="{{ route('admin.ppdb.periods.create') }}" class="btn btn-primary">Tambah Periode</a></div>
            @endif
        </div>
    </div>
@endsection
