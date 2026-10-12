@extends('layouts.public')

@section('title', 'Prestasi')
@section('meta_description', 'Prestasi sekolah, siswa, guru, dan tim SD Negeri 1 Jatinom')
@section('canonical', route('achievements.index'))
@section('og_title', 'Prestasi')
@section('og_description', 'Prestasi sekolah, siswa, guru, dan tim SD Negeri 1 Jatinom')
@section('og_url', route('achievements.index'))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Prestasi'],
    ]" />

    <x-public.page-header
        title="Prestasi"
        subtitle="Prestasi sekolah, siswa, guru, dan tim SD Negeri 1 Jatinom"
    />

    {{-- Filters --}}
    <x-public.filter-panel
        action="{{ route('achievements.index') }}"
        :showReset="true"
        resetUrl="{{ route('achievements.index') }}"
    >
        <div class="col-md-4">
            <label for="category" class="form-label">Kategori</label>
            <select id="category" name="category" class="form-select">
                <option value="">Semua Kategori</option>
                @foreach (\App\Enums\AchievementCategory::cases() as $ac)
                    <option value="{{ $ac->value }}" @selected(request('category') === $ac->value)>
                        {{ $ac->label() }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="level" class="form-label">Tingkat</label>
            <select id="level" name="level" class="form-select">
                <option value="">Semua Tingkat</option>
                @foreach (\App\Enums\AchievementLevel::cases() as $al)
                    <option value="{{ $al->value }}" @selected(request('level') === $al->value)>
                        {{ $al->label() }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="recipient_type" class="form-label">Jenis Penerima</label>
            <select id="recipient_type" name="recipient_type" class="form-select">
                <option value="">Semua Penerima</option>
                @foreach (\App\Enums\AchievementRecipientType::cases() as $art)
                    <option value="{{ $art->value }}" @selected(request('recipient_type') === $art->value)>
                        {{ $art->label() }}
                    </option>
                @endforeach
            </select>
        </div>
    </x-public.filter-panel>

    @if ($achievements->count() > 0)
        <div class="row g-4">
            @foreach ($achievements as $achievement)
                <div class="col-md-6 col-lg-4">
                    <div class="public-card">
                        @if ($achievement->thumbnailUrl())
                            <a href="{{ route('achievements.show', $achievement) }}" class="public-card__media" aria-label="{{ $achievement->title }}">
                                <img src="{{ $achievement->thumbnailUrl() }}" alt="{{ $achievement->imageAltText($achievement->title) }}" loading="lazy">
                            </a>
                        @endif
                        <div class="public-card__body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h2 class="public-card__title mb-0">
                                    <a href="{{ route('achievements.show', $achievement) }}">
                                        {{ $achievement->title }}
                                    </a>
                                </h2>
                                @if ($achievement->is_featured)
                                    <i class="fas fa-star" aria-hidden="true" style="color: var(--color-accent);" title="Prestasi unggulan"></i>
                                @endif
                            </div>
                            <p class="public-card__text mb-2">
                                <span class="category-badge me-1">{{ $achievement->category->label() }}</span>
                                <span class="badge-status badge-status--upcoming">{{ $achievement->level->label() }}</span>
                            </p>
                            @if ($achievement->publicRecipientName())
                                <p class="small mb-1">
                                    <i class="fas fa-user me-1" aria-hidden="true" style="color: var(--color-text-muted); width: 1rem;"></i>
                                    {{ $achievement->publicRecipientName() }}
                                </p>
                            @endif
                            <p class="small mb-1">
                                <i class="fas fa-calendar me-1" aria-hidden="true" style="color: var(--color-text-muted); width: 1rem;"></i>
                                {{ $achievement->achievement_date->isoFormat('D MMM YYYY') }}
                            </p>
                            @if ($achievement->organizer)
                                <p class="small mb-1">
                                    <i class="fas fa-building me-1 text-secondary" aria-hidden="true" style="width: 1rem;"></i>
                                    {{ $achievement->organizer }}
                                </p>
                            @endif
                            @if ($achievement->summary)
                                <p class="small text-muted mt-2 mb-0">
                                    {{ Str::limit($achievement->summary, 120) }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4">
            {{ $achievements->links() }}
        </div>
    @else
        <x-public.empty-state
            icon="fas fa-trophy"
            title="Data prestasi belum tersedia"
            message="Prestasi siswa dan sekolah akan tampil di sini setelah dipublikasikan."
            actionUrl="{{ route('achievements.index') }}"
            actionLabel="Reset Filter"
        />
    @endif
@endsection
