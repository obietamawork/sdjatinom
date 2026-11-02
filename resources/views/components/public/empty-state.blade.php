@props([
    'icon' => 'fas fa-info-circle',
    'title' => 'Belum ada konten',
    'message' => 'Konten belum tersedia.',
    'actionUrl' => null,
    'actionLabel' => 'Kembali',
    'compact' => false,
])

@php
    $homeUrl = route('home');
    // Never offer a secondary button that leads home again or reloads this exact page.
    $showSecondary = $actionUrl
        && rtrim($actionUrl, '/') !== rtrim($homeUrl, '/')
        && rtrim($actionUrl, '/') !== rtrim(request()->fullUrl(), '/');
    $suggestions = collect([
        'announcements.index' => 'Pengumuman',
        'agendas.index' => 'Agenda',
        'staff-members.index' => 'Guru & Staf',
        'contact.index' => 'Kontak',
    ])->reject(fn ($label, $routeName) => request()->routeIs($routeName));
@endphp

<div class="empty-state {{ $compact ? 'empty-state--compact' : '' }}">
    <div class="empty-state__icon">
        <i class="{{ $icon }}" aria-hidden="true"></i>
    </div>
    <p class="empty-state__title">{{ $title }}</p>
    <p class="empty-state__text">{{ $message }}</p>
    @if ($slot->isNotEmpty())
        <p class="empty-state__note">{{ $slot }}</p>
    @endif
    <div class="empty-state__actions">
        <a href="{{ $homeUrl }}" class="btn-public-primary">
            <i class="fas fa-house me-1" aria-hidden="true"></i>
            Kembali ke Beranda
        </a>
        @if ($showSecondary)
            <a href="{{ $actionUrl }}" class="btn-public-ghost">
                <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
                {{ $actionLabel }}
            </a>
        @endif
    </div>
    <div class="empty-state__suggestions" aria-label="Tautan informasi lain">
        @foreach ($suggestions as $routeName => $label)
            <a href="{{ route($routeName) }}">{{ $label }}</a>
        @endforeach
    </div>
</div>
