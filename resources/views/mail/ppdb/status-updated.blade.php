@extends('mail.layout', ['title' => 'Pembaruan Status PPDB'])

@section('content')
    <h1 style="font-size:24px;margin:0 0 16px">Status PPDB diperbarui</h1>
    <p><strong>Nomor pendaftaran:</strong><br>{{ $registrationNumber }}</p>
    <p><strong>Status terbaru:</strong><br>{{ $statusLabel }}</p>
    <p><a href="{{ $trackingUrl }}" style="color:#a62b32;font-weight:700">Lihat riwayat status</a></p>
    <p>Gunakan kode tracking privat yang diterima saat pendaftaran. Email ini tidak memuat data pribadi calon siswa.</p>
@endsection
