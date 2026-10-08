@extends('layouts.public')

@section('title', 'Lacak Status Pengaduan')
@section('meta_description', 'Lacak status pengaduan SD Negeri 1 Jatinom dengan kode pelacakan.')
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
        placeholder="Contoh: ADU-R4NB-7YC2-M9HX-3KPE"
        title="Masukkan kode pelacakan"
        description="Gunakan kode pelacakan dari bukti pengiriman laporan."
    />
@endsection
