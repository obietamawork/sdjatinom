@extends('layouts.public')

@section('title', 'Unduhan — SD Negeri 1 Jatinom')
@section('meta_description', 'Dokumen resmi dan informasi publik SD Negeri 1 Jatinom yang dapat diunduh.')
@section('canonical', route('downloads.index'))
@section('og_title', 'Unduhan — SD Negeri 1 Jatinom')
@section('og_description', 'Dokumen resmi dan informasi publik SD Negeri 1 Jatinom yang dapat diunduh.')
@section('og_url', route('downloads.index'))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Unduhan'],
    ]" />

    <x-public.page-header
        title="Unduhan"
        subtitle="Dokumen resmi dan informasi publik yang dapat diunduh."
    />

    {{-- Category Filter --}}
    @if ($downloads->count() > 0 || request('category'))
        <div class="mb-4">
            <div class="filter-btn-group" role="group" aria-label="Filter kategori unduhan">
                <a href="{{ route('downloads.index') }}"
                   class="filter-btn {{ !request('category') ? 'active' : '' }}">
                    Semua
                </a>
                @foreach (\App\Enums\DownloadCategory::cases() as $dc)
                    <a href="{{ route('downloads.index', array_merge(request()->query(), ['category' => $dc->value])) }}"
                       class="filter-btn {{ request('category') === $dc->value ? 'active' : '' }}">
                        {{ $dc->label() }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Downloads List --}}
    @if ($downloads->count() > 0)
        <div class="row g-4">
            @foreach ($downloads as $download)
                <div class="col-md-6 col-lg-4">
                    <div class="public-card">
                        <div class="public-card__body">
                            <div class="d-flex align-items-start mb-2">
                                <div class="me-3" style="flex-shrink: 0;">
                                    <i class="fas fa-file-alt fa-2x" aria-hidden="true" style="color: var(--color-primary);"></i>
                                </div>
                                <div class="flex-grow-1 min-width-0">
                                    <h3 class="public-card__title mb-1">
                                        <a href="{{ route('downloads.show', $download) }}">
                                            {{ $download->title }}
                                        </a>
                                    </h3>
                                    <span class="category-badge small">{{ $download->category->label() }}</span>
                                </div>
                            </div>
                            @if ($download->description)
                                <p class="public-card__text mt-2">
                                    {{ Str::limit($download->description, 120) }}
                                </p>
                            @endif
                            <div class="public-card__meta">
                                <span>
                                    <i class="fas fa-file me-1" aria-hidden="true"></i>
                                    .{{ $download->extension }}
                                </span>
                                <span>
                                    <i class="fas fa-weight me-1" aria-hidden="true"></i>
                                    {{ $download->formattedSize() }}
                                </span>
                                <span>
                                    <i class="fas fa-download me-1" aria-hidden="true"></i>
                                    {{ number_format($download->download_count) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 public-pagination">
            {{ $downloads->links() }}
        </div>
    @else
        @php
            $emptyMessage = request('category')
                ? 'Tidak ada unduhan dalam kategori ini.'
                : 'Belum ada dokumen unduhan yang tersedia.';
        @endphp
        <x-public.empty-state
            icon="fas fa-download"
            :message="$emptyMessage"
            actionUrl="{{ route('downloads.index') }}"
            actionLabel="Reset Filter"
        />
    @endif
@endsection