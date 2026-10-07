@extends('layouts.public')

@section('title', 'Lacak Status Pengaduan')
@section('meta_description', 'Lacak status pengaduan SD Negeri 1 Jatinom dengan nomor tiket dan kode tracking.')
@section('canonical', route('complaints.tracking'))
@section('robots', 'noindex,nofollow')

@section('content')
    <x-public.breadcrumb :links="[['label' => 'Kritik dan Pengaduan', 'url' => route('complaints.index')], ['label' => 'Lacak Status']]" />
    <x-public.page-header
        title="Lacak Status Pengaduan"
        subtitle="Lihat perkembangan laporan tanpa menampilkan isi laporan atau identitas pelapor"
        icon="fas fa-magnifying-glass"
    />

    <x-public.tracking-form
        :action="route('complaints.track')"
        number-name="ticket_number"
        number-label="Nomor tiket"
        number-placeholder="Contoh: ADU-2026-000001"
        title="Masukkan data tracking"
        description="Gunakan nomor tiket dan kode tracking privat dari bukti pengiriman laporan."
    />
@endsection
