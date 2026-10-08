@extends('layouts.public')

@section('title', 'Lacak Status PPDB')
@section('meta_description', 'Lacak status pendaftaran PPDB SD Negeri 1 Jatinom dengan kode pelacakan.')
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
        placeholder="Contoh: PPDB-K7M2-9XQ4-TH5R-A8WD"
        title="Masukkan kode pelacakan"
        description="Gunakan kode pelacakan dari bukti pengiriman PPDB."
    />
@endsection
