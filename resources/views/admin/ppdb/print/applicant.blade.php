@extends('admin.ppdb.print.layout')

@section('title', 'Data Pendaftar ' . ($applicant->registration_number ?: $applicant->full_name))

@section('content')
    <div class="document-title"><h2>Data Pendaftar PPDB</h2><p>{{ $applicant->period->name }} · Tahun Ajaran {{ $applicant->period->school_year }}</p></div>
    <table class="details">
        <tr><th>Nomor pendaftaran</th><td class="mono">{{ $applicant->registration_number ?: 'Draft' }}</td></tr>
        <tr><th>Status</th><td>{{ $applicant->status->label() }}</td></tr>
        <tr><th>Nama lengkap</th><td>{{ $applicant->full_name }}</td></tr>
        <tr><th>NISN</th><td>{{ $applicant->nisn ?: '—' }}</td></tr>
        <tr><th>NIK</th><td>{{ $applicant->nik }}</td></tr>
        <tr><th>Jenis kelamin</th><td>{{ $applicant->genderLabel() }}</td></tr>
        <tr><th>Tempat, tanggal lahir</th><td>{{ $applicant->birth_place }}, {{ $applicant->birth_date->isoFormat('D MMMM YYYY') }}</td></tr>
        <tr><th>Alamat</th><td>{!! nl2br(e($applicant->address)) !!}</td></tr>
        <tr><th>Asal TK/RA</th><td>{{ $applicant->previous_school ?: '—' }}</td></tr>
    </table>
    <h3 class="section-title">Orang Tua/Wali</h3>
    <table class="details"><tr><th>Nama</th><td>{{ $applicant->guardian_name }}</td></tr><tr><th>Hubungan</th><td>{{ $applicant->guardian_relationship }}</td></tr><tr><th>Telepon</th><td>{{ $applicant->guardian_phone }}</td></tr><tr><th>Email</th><td>{{ $applicant->guardian_email ?: '—' }}</td></tr></table>
    <h3 class="section-title">Kelengkapan Dokumen</h3>
    <table><thead><tr><th>Dokumen</th><th>Nama berkas</th><th>Status</th></tr></thead><tbody>@foreach(\App\Enums\PpdbDocumentType::cases() as $type)@php $document = $applicant->documents->firstWhere('type', $type); @endphp<tr><td>{{ $type->label() }}</td><td>{{ $document?->original_name ?: '—' }}</td><td>{{ $document ? 'Tersimpan' : 'Belum ada' }}</td></tr>@endforeach</tbody></table>
    <h3 class="section-title">Riwayat Status</h3>
    <table><thead><tr><th>Waktu</th><th>Status</th><th>Catatan</th></tr></thead><tbody>@forelse($applicant->statusHistories as $history)<tr><td>{{ $history->created_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}</td><td>{{ $history->to_status->label() }}</td><td>{{ $history->note ?: '—' }}</td></tr>@empty<tr><td colspan="3">Belum ada riwayat.</td></tr>@endforelse</tbody></table>
@endsection
