@extends('layouts.public')

@section('title', 'Laporan Berhasil Dikirim')
@section('meta_description', 'Laporan kritik, saran, atau pengaduan berhasil diterima.')

@section('content')
    <section class="ppdb-success complaint-success" aria-labelledby="complaint-success-title">
        <span class="ppdb-success__icon" aria-hidden="true"><i class="fas fa-check"></i></span>
        <span class="ppdb-kicker">Laporan Berhasil Dikirim</span>
        <h1 id="complaint-success-title">Terima kasih atas masukan Anda</h1>
        <p>Laporan <strong>{{ $ticket->title }}</strong> sudah diterima dan akan ditinjau oleh administrator sekolah.</p>
        @if (session('complaints.submitted_tracking_token'))
            <div class="ppdb-registration-number ppdb-tracking-token">
                <span>Kode Pelacakan</span>
                <strong>{{ session('complaints.submitted_tracking_token') }}</strong>
            </div>
            <p class="ppdb-success__notice">Simpan kode pelacakan ini. Hanya kode inilah yang diperlukan untuk melihat status tanpa membuka isi laporan atau identitas pelapor, dan kode tidak bisa ditampilkan lagi.</p>
        @endif
        <div class="ppdb-registration-number">
            <span>Nomor Tiket</span>
            <strong>{{ $ticket->ticket_number }}</strong>
        </div>
        @if (! session('complaints.submitted_tracking_token'))
            <p class="ppdb-success__notice">Simpan atau catat nomor tiket ini. Nomor tiket tidak digunakan untuk membuka data pribadi atau lampiran melalui halaman publik.</p>
        @endif
        <div class="ppdb-form__actions">
            <a href="{{ route('home') }}" class="btn-public-ghost"><i class="fas fa-house" aria-hidden="true"></i> Kembali ke Beranda</a>
            <a href="{{ route('complaints.tracking') }}" class="btn-public-ghost"><i class="fas fa-route" aria-hidden="true"></i> Lacak status</a>
            <button type="button" class="btn-public-primary" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i> Cetak Nomor Tiket</button>
        </div>
    </section>
@endsection
