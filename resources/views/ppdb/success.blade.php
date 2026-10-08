@extends('layouts.public')

@section('title', 'Pendaftaran PPDB Berhasil')
@section('meta_description', 'Pendaftaran PPDB SD Negeri 1 Jatinom berhasil dikirim.')

@section('content')
    <section class="ppdb-success" aria-labelledby="ppdb-success-title">
        <span class="ppdb-success__icon" aria-hidden="true"><i class="fas fa-check"></i></span>
        <span class="ppdb-kicker">Pendaftaran Berhasil Dikirim</span>
        <h1 id="ppdb-success-title">Terima kasih, {{ $applicant->guardian_name }}</h1>
        <p>Data calon siswa <strong>{{ $applicant->full_name }}</strong> sudah diterima untuk {{ $applicant->period->name }}.</p>
        @if (session('ppdb.submitted_tracking_token'))
            <div class="ppdb-registration-number ppdb-tracking-token">
                <span>Kode Pelacakan</span>
                <strong>{{ session('ppdb.submitted_tracking_token') }}</strong>
            </div>
            <p class="ppdb-success__notice">Simpan kode pelacakan ini. Hanya kode inilah yang diperlukan untuk melihat status dari perangkat mana pun, dan kode tidak bisa ditampilkan lagi.</p>
        @endif
        <div class="ppdb-registration-number">
            <span>Nomor Pendaftaran</span>
            <strong>{{ $applicant->registration_number }}</strong>
        </div>
        @if (! session('ppdb.submitted_tracking_token'))
            <p class="ppdb-success__notice">Simpan atau catat nomor ini. Pihak sekolah akan menghubungi melalui kontak wali jika diperlukan verifikasi lebih lanjut.</p>
        @endif
        <div class="ppdb-form__actions">
            <a href="{{ route('home') }}" class="btn-public-ghost"><i class="fas fa-house" aria-hidden="true"></i> Kembali ke Beranda</a>
            <a href="{{ route('ppdb.tracking') }}" class="btn-public-ghost"><i class="fas fa-route" aria-hidden="true"></i> Lacak status</a>
            <button type="button" class="btn-public-primary" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i> Cetak Bukti</button>
        </div>
    </section>
@endsection
