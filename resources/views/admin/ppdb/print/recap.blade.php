@extends('admin.ppdb.print.layout')

@section('title', 'Rekap Pendaftar PPDB')

@section('content')
    <div class="document-title"><h2>Rekap Pendaftar PPDB</h2><p>{{ $period ? $period->name . ' · Tahun Ajaran ' . $period->school_year : 'Seluruh periode' }}@if($filters['status'] ?? null) · Status {{ \App\Enums\PpdbApplicantStatus::from($filters['status'])->label() }}@endif</p></div>
    <table><thead><tr><th style="width:28px">No.</th><th>Nomor Pendaftaran</th><th>Nama Calon Siswa</th><th>NISN</th><th>Status</th><th>Tanggal Kirim</th></tr></thead><tbody>
        @forelse($applicants as $applicant)
            <tr><td>{{ $loop->iteration }}</td><td class="mono">{{ $applicant->registration_number }}</td><td>{{ $applicant->full_name }}</td><td>{{ $applicant->nisn ?: '—' }}</td><td>{{ $applicant->status->label() }}</td><td>{{ $applicant->submitted_at?->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY') ?: '—' }}</td></tr>
        @empty
            <tr><td colspan="6">Tidak ada data pendaftar sesuai filter.</td></tr>
        @endforelse
    </tbody></table>
    <p class="muted">Total pendaftar: {{ number_format($applicants->count(), 0, ',', '.') }}</p>
@endsection
