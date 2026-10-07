@extends('mail.layout', ['title' => 'Laporan Diterima'])

@section('content')
    <h1 style="font-size:24px;margin:0 0 16px">Laporan berhasil diterima</h1>
    <p>Simpan kedua kode berikut untuk memantau tindak lanjut:</p>
    <p><strong>Nomor tiket:</strong><br>{{ $ticketNumber }}</p>
    <p><strong>Kode tracking privat:</strong><br>{{ $trackingToken }}</p>
    <p><a href="{{ $trackingUrl }}" style="color:#a62b32;font-weight:700">Lacak status laporan</a></p>
    <p>Demi privasi, email ini tidak memuat judul, kronologi, identitas, atau lampiran laporan.</p>
@endsection
