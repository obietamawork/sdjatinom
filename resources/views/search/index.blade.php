@extends('layouts.public')

@section('title', 'Pencarian')
@section('meta_description', 'Cari informasi resmi SD Negeri 1 Jatinom dari halaman, berita, pengumuman, agenda, direktori, dan unduhan.')

@section('content')
    <x-public.page-header
        title="Pencarian"
        subtitle="Temukan informasi resmi dari konten website SD Negeri 1 Jatinom."
        icon="fas fa-search" />

    <form method="GET" action="{{ route('search.index') }}" class="filter-panel" role="search">
        <div class="row g-3 align-items-end">
            <div class="col-md">
                <label for="q" class="form-label">Kata kunci</label>
                <input type="search" id="q" name="q" class="form-control"
                       value="{{ $query }}" maxlength="120"
                       placeholder="Contoh: jadwal, guru, prestasi, kontak">
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn-premium-primary">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    Cari
                </button>
            </div>
        </div>
    </form>

    @if ($query === '')
        <x-public.empty-state
            icon="fas fa-search"
            title="Masukkan kata kunci"
            message="Pencarian dapat digunakan tanpa AI. Jika AI aktif, ringkasan hasil akan ditambahkan sebagai bantuan." />
    @elseif ($searchResult['results'] === [])
        <x-public.empty-state
            icon="fas fa-file-circle-question"
            title="Tidak ada hasil"
            message="Belum ada konten resmi yang cocok dengan kata kunci tersebut." />
    @else
        @if ($searchResult['summary'])
            <section class="search-summary" aria-label="Ringkasan pencarian AI">
                <span class="search-summary__label">Ringkasan AI</span>
                <p>{{ $searchResult['summary'] }}</p>
            </section>
        @elseif ($searchResult['fallback_used'])
            <div class="alert alert-light border" role="status">
                Ringkasan AI tidak tersedia. Hasil di bawah berasal dari pencarian database.
                @if (! empty($searchResult['fallback_reason']) && $searchResult['fallback_reason'] !== 'no_database_results')
                    <span class="d-block small text-muted mt-1">Kode fallback: {{ $searchResult['fallback_reason'] }}</span>
                @endif
            </div>
        @endif

        <div class="row g-4">
            @foreach ($searchResult['results'] as $item)
                <div class="col-md-6 col-lg-4">
                    <article class="public-card h-100">
                        <div class="public-card__body">
                            <span class="category-badge mb-2">{{ $item['type'] }}</span>
                            <h2 class="public-card__title">
                                <a href="{{ $item['url'] }}">{{ $item['title'] }}</a>
                            </h2>
                            <p class="public-card__text">{{ $item['excerpt'] }}</p>
                            <div class="public-card__meta">
                                <a href="{{ $item['url'] }}" class="section-action-link">
                                    Buka sumber
                                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif
@endsection
