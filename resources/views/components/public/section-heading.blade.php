@props([
    'title' => '',
    'subtitle' => '',
    'icon' => '',
    'actionUrl' => null,
    'actionLabel' => null,
])

<div class="section-heading-wrapper">
    <div class="section-heading-content">
        <h2 class="public-heading public-heading--section mb-1">
            @if ($icon)
                <i class="{{ $icon }} me-2" aria-hidden="true"></i>
            @endif
            {{ $title }}
        </h2>
        @if ($subtitle)
            <p class="text-muted mb-0" style="font-size: 0.9rem;">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($actionUrl && $actionLabel)
        <div class="section-heading-action">
            <a href="{{ $actionUrl }}" class="section-action-link">
                {{ $actionLabel }} <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i>
            </a>
        </div>
    @endif
</div>