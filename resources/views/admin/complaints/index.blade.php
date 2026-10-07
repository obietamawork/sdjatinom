@extends('layouts.admin')

@section('title', 'Kritik dan Pengaduan')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-0">Kritik dan Pengaduan</h1>
        <p class="text-muted small mb-0">Tinjau laporan, status, dan catatan tindak lanjut</p>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="{{ route('admin.complaints.index') }}" class="row g-3">
            <div class="col-xl-4"><label for="search" class="form-label">Cari</label><input type="search" id="search" name="search" maxlength="180" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Nomor tiket, judul, atau nama"></div>
            <div class="col-md-4 col-xl-2"><label for="status" class="form-label">Status</label><select id="status" name="status" class="form-select"><option value="">Semua status</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-2"><label for="submission_type" class="form-label">Jenis</label><select id="submission_type" name="submission_type" class="form-select"><option value="">Semua jenis</option>@foreach($submissionTypes as $type)<option value="{{ $type->value }}" @selected(($filters['submission_type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-2"><label for="category" class="form-label">Kategori</label><select id="category" name="category" class="form-select"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>{{ $category->label() }}</option>@endforeach</select></div>
            <div class="col-xl-2 d-flex align-items-end gap-2"><button class="btn btn-primary flex-grow-1" type="submit"><i class="fas fa-search me-1" aria-hidden="true"></i> Cari</button><a href="{{ route('admin.complaints.index') }}" class="btn btn-outline-secondary" aria-label="Reset filter"><i class="fas fa-rotate-left" aria-hidden="true"></i></a></div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body p-0">
        @if ($tickets->isNotEmpty())
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th class="ps-3">Laporan</th><th>Pelapor</th><th>Kategori</th><th>Status</th><th>Dikirim</th><th class="text-end pe-3">Aksi</th></tr></thead>
                <tbody>@foreach ($tickets as $ticket)<tr>
                    <td class="ps-3"><strong>{{ $ticket->title }}</strong><br><code>{{ $ticket->ticket_number }}</code> · <small>{{ $ticket->submission_type->label() }}</small></td>
                    <td>{{ $ticket->reporterLabel() }}</td>
                    <td>{{ $ticket->category->label() }}</td>
                    <td><span class="badge bg-{{ $ticket->status->badgeClass() }}">{{ $ticket->status->label() }}</span></td>
                    <td class="small text-muted">{{ $ticket->submitted_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}</td>
                    <td class="text-end pe-3"><a href="{{ route('admin.complaints.show', $ticket) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye me-1" aria-hidden="true"></i> Detail</a></td>
                </tr>@endforeach</tbody>
            </table></div>
            <div class="p-3">{{ $tickets->links() }}</div>
        @else
            <div class="p-5 text-center"><i class="fas fa-inbox fa-2x text-muted mb-3" aria-hidden="true"></i><h2 class="h5">Belum ada laporan</h2><p class="text-muted mb-0">Tidak ada laporan yang sesuai dengan filter saat ini.</p></div>
        @endif
    </div></div>
@endsection
