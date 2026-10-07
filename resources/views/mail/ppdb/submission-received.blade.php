@extends('mail.layout', ['title' => 'Pendaftaran PPDB Diterima'])

@section('content')
    <h1 style="font-size:24px;margin:0 0 16px">Pendaftaran PPDB berhasil diterima</h1>
    <p>Simpan kedua kode berikut untuk memantau proses pendaftaran:</p>
    <p><strong>Nomor pendaftaran:</strong><br>{{ $registrationNumber }}</p>
    <p><strong>Kode tracking privat:</strong><br>{{ $trackingToken }}</p>
    <p><a href="{{ $trackingUrl }}" style="color:#a62b32;font-weight:700">Lacak status PPDB</a></p>
    <p>Kode tracking hanya ditampilkan pada bukti pengiriman dan email ini. Jangan membagikannya kepada pihak lain.</p>
@endsection
