@extends('layouts.public')

@section('title', 'Fasilitas')
@section('meta_description', 'Sarana dan prasarana SD Negeri 1 Jatinom')
@section('canonical', route('facilities.index'))
@section('og_title', 'Fasilitas')
@section('og_description', 'Sarana dan prasarana SD Negeri 1 Jatinom')
@section('og_url', route('facilities.index'))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Fasilitas'],
    ]" />

    <x-public.page-header
        title="Fasilitas"
        subtitle="Sarana dan prasarana SD Negeri 1 Jatinom"
    />

    {{-- Filters --}}
    <div class="filter-panel">
        <form method="GET" action="{{ route('facilities.index') }}" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="type" class="form-label">Jenis Fasilitas</label>
                <select id="type" name="type" class="form-select">
                    <option value="">Semua Jenis</option>
                    @foreach (\App\Enums\FacilityType::cases() as $ft)
                        <option value="{{ $ft->value }}" @selected(request('type') === $ft->value)>
                            {{ $ft->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label for="condition" class="form-label">Kondisi</label>
                <select id="condition" name="condition" class="form-select">
                    <option value="">Semua Kondisi</option>
                    @foreach (\App\Enums\FacilityCondition::cases() as $fc)
                        <option value="{{ $fc->value }}" @selected(request('condition') === $fc->value)>
                            {{ $fc->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn-premium-primary w-100">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    Filter
                </button>
            </div>
        </form>
    </div>

    @if ($facilities->count() > 0)
        <div class="row g-4">
            @foreach ($facilities as $facility)
                <div class="col-md-6 col-lg-4">
                    <div class="public-card">
                        @if ($facility->thumbnailUrl())
                            <a href="{{ route('facilities.show', $facility) }}" class="public-card__media" aria-label="{{ $facility->name }}">
                                <img src="{{ $facility->thumbnailUrl() }}" alt="{{ $facility->imageAltText($facility->name) }}" loading="lazy">
                            </a>
                        @endif
                        <div class="public-card__body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h2 class="public-card__title mb-0">
                                    <a href="{{ route('facilities.show', $facility) }}">
                                        {{ $facility->name }}
                                    </a>
                                </h2>
                            </div>
                            <p class="public-card__text mb-2">
                                <span class="category-badge me-1">{{ $facility->type->label() }}</span>
                                @php
                                    $conditionClass = match ($facility->condition->value) {
                                        'good' => 'badge-status--ongoing',
                                        'fair' => 'badge-status--featured',
                                        'needs_attention' => 'badge-status--pinned',
                                        default => '',
                                    };
                                @endphp
                                <span class="badge-status {{ $conditionClass }}">{{ $facility->condition->label() }}</span>
                            </p>
                            @if ($facility->location)
                                <p class="small mb-1">
                                    <i class="fas fa-map-marker-alt me-1" aria-hidden="true" style="color: var(--color-text-muted); width: 1rem;"></i>
                                    {{ $facility->location }}
                                </p>
                            @endif
                            @if ($facility->quantity)
                                <p class="small mb-1">
                                    <i class="fas fa-cubes me-1" aria-hidden="true" style="color: var(--color-text-muted); width: 1rem;"></i>
                                    {{ $facility->quantity }} unit
                                </p>
                            @endif
                            @if ($facility->summary)
                                <p class="small text-muted mt-2 mb-0">
                                    {{ Str::limit($facility->summary, 120) }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4 public-pagination">
            {{ $facilities->links() }}
        </div>
    @else
        @php
            $hasFilter = request('type') || request('condition');
        @endphp
        <x-public.empty-state
            icon="fas fa-building"
            :title="$hasFilter ? 'Tidak ada hasil' : 'Data fasilitas belum tersedia'"
            :message="$hasFilter ? 'Tidak ada fasilitas yang sesuai dengan filter.' : 'Daftar fasilitas sekolah akan tampil di sini setelah dipublikasikan.'"
            :actionUrl="$hasFilter ? route('facilities.index') : route('home')"
            :actionLabel="$hasFilter ? 'Reset Filter' : 'Kembali ke Beranda'"
        />
    @endif
@endsection
