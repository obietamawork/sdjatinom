@props([
    'title' => '',
    'subtitle' => '',
    'icon' => '',
    'compact' => false,
])

<div class="page-header {{ $compact ? 'page-header--sm' : '' }}">
    <div class="page-header__inner">
        @if ($icon)
            <i class="{{ $icon }} page-header__icon" aria-hidden="true"></i>
        @endif
        <h1 class="page-header__title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="page-header__subtitle">{{ $subtitle }}</p>
        @endif
    </div>
</div>