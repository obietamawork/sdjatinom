@extends('layouts.public')

@section('title', 'Status Pengaduan')
@section('meta_description', 'Status pengaduan SD Negeri 1 Jatinom.')
@section('robots', 'noindex,nofollow')

@section('content')
    <section class="ppdb-success complaint-success tracking-result" aria-labelledby="complaint-tracking-title">
        <span class="ppdb-success__icon" aria-hidden="true"><i class="fas fa-route"></i></span>
        <span class="ppdb-kicker">Status Pengaduan</span>
        <h1 id="complaint-tracking-title">{{ $ticket->status->label() }}</h1>
        <p>Status laporan berhasil ditemukan. Isi laporan dan identitas pelapor tetap tidak ditampilkan di halaman publik.</p>

        <div class="ppdb-registration-number">
            <span>Nomor Tiket</span>
            <strong>{{ $ticket->ticket_number }}</strong>
        </div>

        <dl class="tracking-result__meta">
            <div><dt>Diterima</dt><dd>{{ $ticket->submitted_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm') }} WIB</dd></div>
            <div><dt>Status saat ini</dt><dd>{{ $ticket->status->label() }}</dd></div>
        </dl>

        @if ($ticket->status === \App\Enums\ComplaintStatus::Resolved)
            <p class="tracking-result__notice">Laporan tercatat selesai ditindaklanjuti. Jika masih ada informasi tambahan, silakan sampaikan melalui <a href="{{ route('complaints.create') }}">formulir pengaduan</a>.</p>
        @elseif ($ticket->status === \App\Enums\ComplaintStatus::Rejected)
            <p class="tracking-result__notice">Laporan tercatat tidak dapat diproses lebih lanjut. Silakan hubungi sekolah melalui <a href="{{ route('contact.index') }}">kontak resmi</a> bila memerlukan penjelasan.</p>
        @else
            <p class="tracking-result__notice">Laporan sedang berada dalam proses pemeriksaan atau tindak lanjut.</p>
        @endif

        <div class="tracking-result__timeline" aria-labelledby="complaint-history-title">
            <h2 id="complaint-history-title">Riwayat status</h2>
            <ol class="ppdb-history">
                @forelse ($ticket->statusHistories as $history)
                    <li>
                        <strong>{{ $history->to_status->label() }}</strong>
                        <small>{{ $history->created_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }} WIB</small>
                    </li>
                @empty
                    <li class="text-muted">Riwayat status belum tersedia.</li>
                @endforelse
            </ol>
        </div>

        <div class="ppdb-form__actions">
            <a href="{{ route('complaints.tracking') }}" class="btn-public-ghost"><i class="fas fa-magnifying-glass" aria-hidden="true"></i> Lacak tiket lain</a>
            <a href="{{ route('contact.index') }}" class="btn-public-primary"><i class="fas fa-phone" aria-hidden="true"></i> Kontak sekolah</a>
        </div>
    </section>
@endsection
