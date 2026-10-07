@extends('layouts.admin')

@section('title', 'Detail '.$ticket->ticket_number)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div><a href="{{ route('admin.complaints.index') }}" class="small text-decoration-none"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali</a><h1 class="h3 fw-bold mt-2 mb-1">{{ $ticket->title }}</h1><code>{{ $ticket->ticket_number }}</code></div>
        <span class="badge bg-{{ $ticket->status->badgeClass() }} fs-6">{{ $ticket->status->label() }}</span>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white"><h2 class="h5 mb-0">Laporan Asli</h2></div><div class="card-body">
                <dl class="row complaint-detail-list"><dt class="col-sm-4">Jenis</dt><dd class="col-sm-8">{{ $ticket->submission_type->label() }}</dd><dt class="col-sm-4">Kategori</dt><dd class="col-sm-8">{{ $ticket->category->label() }}</dd><dt class="col-sm-4">Pelapor</dt><dd class="col-sm-8">{{ $ticket->reporterLabel() }}</dd><dt class="col-sm-4">Kontak</dt><dd class="col-sm-8">{{ $ticket->is_anonymous ? 'Tidak disimpan' : ($ticket->contact ?: 'Tidak dicantumkan') }}</dd><dt class="col-sm-4">Dikirim</dt><dd class="col-sm-8">{{ $ticket->submitted_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm') }} WIB</dd></dl>
                <hr><h3 class="h6">Kronologi atau Isi Masukan</h3><div class="complaint-original-report">{!! nl2br(e($ticket->chronology)) !!}</div>
            </div></div>

            <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white"><h2 class="h5 mb-0">Lampiran Privat</h2></div><div class="card-body">
                @if ($ticket->hasAttachment())
                    <p class="mb-3"><strong>{{ $ticket->attachment_original_name }}</strong><br><small class="text-muted">{{ number_format($ticket->attachment_size / 1024, 0, ',', '.') }} KB · {{ $ticket->attachment_mime_type }}</small></p>
                    <a href="{{ route('admin.complaints.attachment.download', $ticket) }}" class="btn btn-outline-primary"><i class="fas fa-download me-1" aria-hidden="true"></i> Unduh Lampiran</a>
                @else
                    <p class="text-muted mb-0">Pelapor tidak menyertakan lampiran.</p>
                @endif
            </div></div>

            <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h2 class="h5 mb-0">Tindak Lanjut</h2></div><div class="card-body">
                <form method="POST" action="{{ route('admin.complaints.follow-ups.store', $ticket) }}" class="mb-4">@csrf
                    <label for="follow_up_note" class="form-label">Catatan tindak lanjut</label>
                    <textarea id="follow_up_note" name="note" required minlength="3" maxlength="5000" rows="4" class="form-control @error('note') is-invalid @enderror">{{ old('note') }}</textarea>
                    @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-plus me-1" aria-hidden="true"></i> Tambahkan Catatan</button>
                </form>
                <ol class="complaint-timeline">
                    @forelse ($ticket->followUps as $followUp)
                        <li>
                            <p>{{ $followUp->note }}</p>
                            <small>
                                {{ $followUp->created_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }} WIB
                                @if ($followUp->createdBy)
                                    · {{ $followUp->createdBy->name }}
                                @endif
                            </small>
                        </li>
                    @empty
                        <li class="text-muted">Belum ada catatan tindak lanjut.</li>
                    @endforelse
                </ol>
            </div></div>
        </div>

        <div class="col-xl-4">
            <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white"><h2 class="h5 mb-0">Ubah Status</h2></div><div class="card-body">
                @if ($transitions !== [])
                    <form method="POST" action="{{ route('admin.complaints.status.update', $ticket) }}">@csrf @method('PATCH')
                        <div class="mb-3"><label for="status" class="form-label">Status baru</label><select id="status" name="status" required class="form-select @error('status') is-invalid @enderror"><option value="">Pilih status</option>@foreach($transitions as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach</select>@error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="mb-3"><label for="status_note" class="form-label">Catatan perubahan <span class="text-muted">(opsional)</span></label><textarea id="status_note" name="note" rows="3" maxlength="2000" class="form-control">{{ old('note') }}</textarea></div>
                        <button type="submit" class="btn btn-primary w-100">Perbarui Status</button>
                    </form>
                @else
                    <p class="text-muted mb-0">Status ini bersifat akhir dan tidak memiliki transisi lanjutan.</p>
                @endif
            </div></div>
            <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h2 class="h5 mb-0">Riwayat Status</h2></div><div class="card-body">
                <ol class="ppdb-history">
                    @forelse ($ticket->statusHistories as $history)
                        <li>
                            <strong>{{ $history->to_status->label() }}</strong>
                            <small>{{ $history->created_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }} WIB</small>
                            @if ($history->note)
                                <p>{{ $history->note }}</p>
                            @endif
                            @if ($history->changedBy)
                                <small>Oleh {{ $history->changedBy->name }}</small>
                            @endif
                        </li>
                    @empty
                        <li class="text-muted">Belum ada riwayat status.</li>
                    @endforelse
                </ol>
            </div></div>
        </div>
    </div>
@endsection
