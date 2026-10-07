@extends('layouts.admin')

@section('title', 'Pendaftar PPDB')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 fw-bold mb-0">Pendaftar PPDB</h1><p class="text-muted small mb-0">Tinjau data, dokumen, dan status pendaftaran</p></div>
        <a href="{{ route('admin.ppdb.recap.print', request()->only(['period_id', 'status'])) }}" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="fas fa-print me-1" aria-hidden="true"></i> Cetak Rekap</a>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="{{ route('admin.ppdb.applicants.index') }}" class="row g-3">
            <div class="col-lg-4"><label for="search" class="form-label">Cari</label><input type="search" id="search" name="search" maxlength="150" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Nama, nomor pendaftaran, atau NISN"></div>
            <div class="col-lg-3"><label for="period_id" class="form-label">Periode</label><select id="period_id" name="period_id" class="form-select"><option value="">Semua periode</option>@foreach($periods as $period)<option value="{{ $period->id }}" @selected((string)($filters['period_id'] ?? '') === (string)$period->id)>{{ $period->name }} · {{ $period->school_year }}</option>@endforeach</select></div>
            <div class="col-lg-3"><label for="status" class="form-label">Status</label><select id="status" name="status" class="form-select"><option value="">Semua status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
            <div class="col-lg-2 d-flex align-items-end gap-2"><button class="btn btn-primary flex-grow-1" type="submit"><i class="fas fa-search" aria-hidden="true"></i><span class="visually-hidden">Cari</span></button><a href="{{ route('admin.ppdb.applicants.index') }}" class="btn btn-outline-secondary"><i class="fas fa-rotate-left" aria-hidden="true"></i><span class="visually-hidden">Reset</span></a></div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body p-0">
        @if($applicants->isNotEmpty())
            <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th class="ps-3">Pendaftar</th><th>Nomor</th><th>Periode</th><th>Status</th><th>Diperbarui</th><th class="text-end pe-3">Aksi</th></tr></thead><tbody>
                @foreach($applicants as $applicant)
                    <tr><td class="ps-3"><strong>{{ $applicant->full_name }}</strong><br><small class="text-muted">NISN {{ $applicant->nisn ?: '—' }}</small></td><td><code>{{ $applicant->registration_number ?: 'Draft' }}</code></td><td class="small">{{ $applicant->period->name }}<br><span class="text-muted">{{ $applicant->period->school_year }}</span></td><td><span class="badge bg-{{ $applicant->status->badgeClass() }}">{{ $applicant->status->label() }}</span></td><td class="small text-muted">{{ $applicant->updated_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}</td><td class="text-end pe-3"><a href="{{ route('admin.ppdb.applicants.show', $applicant) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye" aria-hidden="true"></i><span class="visually-hidden">Lihat {{ $applicant->full_name }}</span></a></td></tr>
                @endforeach
            </tbody></table></div><div class="px-3 py-3 border-top">{{ $applicants->links() }}</div>
        @else
            <div class="text-center py-5"><i class="fas fa-user-graduate fa-3x text-muted mb-3" aria-hidden="true"></i><p class="text-muted mb-0">Belum ada pendaftar yang sesuai.</p></div>
        @endif
    </div></div>
@endsection
