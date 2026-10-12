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
    $showSecondary = $actionUrl && rtrim($actionUrl, '/') !== rtrim($homeUrl, '/');
@endphp

<div class="empty-state {{ $compact ? 'empty-state--compact' : '' }}">
    <div class="empty-state__icon">
        <i class="{{ $icon }}" aria-hidden="true"></i>
    </div>
    <p class="empty-state__title">{{ $title }}</p>
    <p class="empty-state__text">{{ $message }}</p>
    @if ($slot ?? false)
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
        <a href="{{ route('announcements.index') }}">Pengumuman</a>
        <a href="{{ route('agendas.index') }}">Agenda</a>
        <a href="{{ route('staff-members.index') }}">Guru &amp; Staf</a>
        <a href="{{ route('contact.index') }}">Kontak</a>
    </div>
</div>
