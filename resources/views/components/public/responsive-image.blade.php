@props([
    'photo' => null,
    'context' => 'thumbnail',
    'alt' => '',
    'class' => '',
    'loading' => 'lazy',
    'fetchPriority' => 'low',
    'sizes' => '',
])

@php
    if (! $photo) {
        return;
    }

    $disk = config('media.disk');
    $storage = \Illuminate\Support\Facades\Storage::disk($disk);

    $variantMap = [
        'hero' => ['hero_desktop', 'hero_tablet', 'hero_mobile'],
        'feature' => ['editorial_feature'],
        'card' => ['content_card'],
        'thumbnail' => ['thumbnail'],
    ];

    $variants = $variantMap[$context] ?? ['thumbnail'];
    $hasMultipleSources = $context === 'hero';

    // Determine the image source
    $photoPath = $photo->path ?? $photo->image_path;
    $filename = $photo->filename ?? basename($photoPath ?? $photo->thumbnail_path ?? '');

    // For non-hero context, use content_card as primary if available
    $primaryVariant = $variants[0];
    $variantDir = str_replace('_', '-', $primaryVariant);
    $variantSubdirectory = $photo->variant_subdirectory ?? 'gallery/photos';
    $variantDirFull = 'media/' . $variantSubdirectory . '/variants/' . $variantDir . '/' . $filename;
    $fallbackPath = $photo->thumbnail_path ?? $photoPath;

    $mainUrl = $storage->exists($variantDirFull)
        ? $storage->url($variantDirFull)
        : $storage->url($fallbackPath);

    // Dimensions
    $defaultWidth = $photo->width ?? 480;
    $defaultHeight = $photo->height ?? 320;

    // First slide in carousel gets eager/high priority
    $isFirstSlide = $loading === 'eager';
@endphp

@if ($hasMultipleSources && $context === 'hero')
    <picture>
        @php
            $heroVariants = ['hero_mobile', 'hero_tablet', 'hero_desktop'];
            $variantMediaMap = [
                'hero_mobile' => '(max-width: 575px)',
                'hero_tablet' => '(max-width: 991px)',
            ];
        @endphp
        @foreach ($heroVariants as $variant)
            @php
                $vDir = 'media/' . $variantSubdirectory . '/variants/' . str_replace('_', '-', $variant) . '/' . $filename;
                $mediaQuery = $variantMediaMap[$variant] ?? null;
            @endphp
            @if ($mediaQuery && $storage->exists($vDir))
                <source media="{{ $mediaQuery }}" srcset="{{ $storage->url($vDir) }}">
            @endif
        @endforeach
        <img
            src="{{ $mainUrl }}"
            alt="{{ $alt }}"
            class="{{ $class }}"
            width="{{ $defaultWidth }}"
            height="{{ $defaultHeight }}"
            loading="{{ $loading }}"
            fetchpriority="{{ $fetchPriority }}"
            @if ($sizes) sizes="{{ $sizes }}" @endif
            {{ $attributes }}
            onerror="this.style.display='none'"
        >
    </picture>
@else
    <img
        src="{{ $mainUrl }}"
        alt="{{ $alt }}"
        class="{{ $class }}"
        width="{{ $defaultWidth }}"
        height="{{ $defaultHeight }}"
        loading="{{ $loading }}"
        fetchpriority="{{ $fetchPriority }}"
        @if ($sizes) sizes="{{ $sizes }}" @endif
        {{ $attributes }}
        onerror="this.style.display='none'"
    >
@endif
