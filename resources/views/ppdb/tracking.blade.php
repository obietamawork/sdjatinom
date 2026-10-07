@extends('layouts.public')

@section('title', 'Lacak Status PPDB')
@section('meta_description', 'Lacak status pendaftaran PPDB SD Negeri 1 Jatinom dengan nomor pendaftaran dan kode tracking.')
@section('canonical', route('ppdb.tracking'))
@section('robots', 'noindex,nofollow')

@section('content')
    <x-public.breadcrumb :links="[['label' => 'PPDB', 'url' => route('ppdb.index')], ['label' => 'Lacak Status']]" />
    <x-public.page-header
        title="Lacak Status PPDB"
        subtitle="Periksa perkembangan pendaftaran tanpa membuka data pribadi calon siswa"
        icon="fas fa-magnifying-glass"
    />

    <x-public.tracking-form
        :action="route('ppdb.track')"
        number-name="registration_number"
        number-label="Nomor pendaftaran"
        number-placeholder="Contoh: PPDB-2026-00001"
        title="Masukkan data tracking"
        description="Gunakan nomor pendaftaran dan kode tracking privat dari bukti pengiriman PPDB."
    />
@endsection
