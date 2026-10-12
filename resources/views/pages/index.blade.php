@extends('layouts.public')

@section('title', 'Halaman Sekolah')
@section('meta_description', 'Daftar halaman resmi SD Negeri 1 Jatinom: profil, sejarah, visi misi, dan informasi lainnya.')
@section('canonical', route('pages.index'))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Halaman Sekolah'],
    ]" />

    <x-public.page-header
        title="Halaman Sekolah"
        subtitle="Profil dan informasi resmi SD Negeri 1 Jatinom"
    />

    @if ($pages->isNotEmpty())
        <div class="quick-links">
            @foreach ($pages as $page)
                <a href="{{ route('pages.show', $page) }}" class="quick-link">
                    <span class="quick-link__tag">Halaman</span>
                    <span class="quick-link__label">{{ $page->title }}</span>
                    @if ($page->excerpt)
                        <span class="quick-link__description">{{ Str::limit(strip_tags($page->excerpt), 90) }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @else
        <x-public.empty-state
            icon="fas fa-file-lines"
            title="Halaman belum tersedia"
            message="Halaman profil dan informasi sekolah akan tampil di sini setelah dipublikasikan."
        />
    @endif
@endsection
