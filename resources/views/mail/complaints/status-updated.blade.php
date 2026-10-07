@extends('mail.layout', ['title' => 'Pembaruan Status Laporan'])

@section('content')
    <h1 style="font-size:24px;margin:0 0 16px">Status laporan diperbarui</h1>
    <p><strong>Nomor tiket:</strong><br>{{ $ticketNumber }}</p>
    <p><strong>Status terbaru:</strong><br>{{ $statusLabel }}</p>
    <p><a href="{{ $trackingUrl }}" style="color:#a62b32;font-weight:700">Lihat riwayat status</a></p>
    <p>Gunakan kode tracking privat yang diterima saat laporan dikirim. Email ini tidak memuat isi laporan atau identitas pelapor.</p>
@endsection
