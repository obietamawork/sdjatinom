@props([
    'name' => 'image',
    'label' => 'Gambar',
    'required' => false,
    'acceptedFormats' => 'JPG, JPEG, PNG, WebP',
    'idealDimensions' => null,
    'idealRatio' => null,
    'minimumDimensions' => null,
    'maximumDimensions' => null,
    'maximumSize' => null,
    'thumbnailNotice' => true,
    'conversionNotice' => true,
    'existingImageUrl' => null,
    'helpText' => null,
])

@php
    // Use config defaults when props are not provided
    $mediaConfig = config('media');
    $acceptedFormats = $acceptedFormats ?: implode(', ', array_map('strtoupper', $mediaConfig['allowed_extensions']));
    $idealDimensions = $idealDimensions ?: $mediaConfig['max_width'] . '×' . $mediaConfig['max_height'] . ' piksel';
    $idealRatio = $idealRatio ?: '';
    $minimumDimensions = $minimumDimensions ?: $mediaConfig['minimum_width'] . '×' . $mediaConfig['minimum_height'] . ' piksel';
    $maximumDimensions = $maximumDimensions ?: (($mediaConfig['max_input_width'] ?? null) && ($mediaConfig['max_input_height'] ?? null) ? $mediaConfig['max_input_width'] . 'x' . $mediaConfig['max_input_height'] . ' piksel' : null);
    $maxSize = $maximumSize ?: (round($mediaConfig['max_upload_kb'] / 1024, 1) . ' MB');
    $hasError = isset($errors) && $errors->has($name);
    $oldValue = old($name);
    $fieldId = Str::slug($name, '_') . '_' . Str::random(6);
    $previewId = $fieldId . '_preview';
    $clearId = $fieldId . '_clear';
    $helpTextId = $fieldId . '_help';
    $guidanceId = $fieldId . '_guidance';
    $fileInputId = $fieldId . '_file';
    $errorId = $fieldId . '_error';
@endphp

<div class="mb-3">
    {{-- Label --}}
    <label for="{{ $fileInputId }}" class="form-label fw-medium">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-label="wajib">*</span>
        @endif
    </label>

    {{-- Guidance notice --}}
    <div class="alert alert-info small py-2 mb-2" id="{{ $guidanceId }}" role="region" aria-label="Petunjuk unggah gambar">
        <ul class="list-unstyled mb-0">
            <li>
                <i class="fas fa-file-image me-1" aria-hidden="true"></i>
                <strong>Format:</strong> {{ $acceptedFormats }}
            </li>
            @if ($idealDimensions)
                <li>
                    <i class="fas fa-expand me-1" aria-hidden="true"></i>
                    <strong>Dimensi ideal:</strong> {{ $idealDimensions }}
                    @if ($idealRatio)
                        (rasio {{ $idealRatio }})
                    @endif
                </li>
            @endif
            @if ($minimumDimensions)
                <li>
                    <i class="fas fa-compress me-1" aria-hidden="true"></i>
                    <strong>Dimensi minimum disarankan:</strong> {{ $minimumDimensions }}
                    — foto yang lebih kecil tetap diterima dan akan diperbesar otomatis.
                </li>
            @endif
            @if ($maximumDimensions)
                <li>
                    <i class="fas fa-ruler-combined me-1" aria-hidden="true"></i>
                    <strong>Dimensi input maksimum:</strong> {{ $maximumDimensions }}
                </li>
            @endif
            <li>
                <i class="fas fa-weight me-1" aria-hidden="true"></i>
                <strong>Ukuran maksimum:</strong> {{ $maxSize }}
            </li>
        </ul>
        @if ($conversionNotice)
            <p class="mb-0 mt-1 small">
                <i class="fas fa-sync-alt me-1" aria-hidden="true"></i>
                Gambar akan dioptimalkan otomatis — diperbesar jika terlalu kecil, diperkecil jika terlalu besar — lalu dikompresi dan dikonversi ke WebP.
            </p>
        @endif
        @if ($thumbnailNotice)
            <p class="mb-0 mt-1 small">
                <i class="fas fa-crop me-1" aria-hidden="true"></i>
                Bagian tepi gambar dapat terpotong pada thumbnail ({{ config('media.thumbnail_width') }}×{{ config('media.thumbnail_height') }} piksel, rasio {{ config('media.thumbnail_ratio') }}).
            </p>
        @endif
    </div>

    {{-- File input --}}
    <input type="file"
           id="{{ $fileInputId }}"
           name="{{ $name }}"
           class="form-control @if ($hasError) is-invalid @endif"
           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
           @if ($required && !$existingImageUrl) required @endif
           aria-describedby="{{ $helpText ? $helpTextId : '' }} {{ $guidanceId }} @if ($hasError) {{ $errorId }} @endif"
           aria-invalid="{{ $hasError ? 'true' : 'false' }}">

    {{-- Error feedback --}}
    @if ($hasError)
        <div id="{{ $errorId }}" class="invalid-feedback" role="alert">
            {{ $errors->first($name) }}
        </div>
    @endif

    {{-- Help text --}}
    @if ($helpText)
        <div id="{{ $helpTextId }}" class="form-text small">
            {{ $helpText }}
        </div>
    @endif

    {{-- Preview --}}
    <div class="mt-2" id="{{ $previewId }}" role="region" aria-live="polite" aria-label="Pratinjau gambar">
        @if ($existingImageUrl)
            <div class="existing-preview">
                <img src="{{ $existingImageUrl }}"
                     alt="Pratinjau gambar saat ini"
                     class="img-thumbnail"
                     style="max-width: 300px; max-height: 200px; object-fit: cover;">
                <p class="small text-muted mt-1 mb-0">
                    <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                    Gambar saat ini. Pilih file baru untuk mengganti.
                </p>
            </div>
        @endif
        <div class="new-preview d-none">
            <img src=""
                 alt="Pratinjau gambar baru"
                 class="img-thumbnail preview-image"
                 style="max-width: 300px; max-height: 200px; object-fit: cover;">
            <button type="button"
                    id="{{ $clearId }}"
                    class="btn btn-outline-danger btn-sm mt-1 d-none"
                    aria-label="Hapus pilihan gambar">
                <i class="fas fa-times me-1" aria-hidden="true"></i> Hapus
            </button>
            <noscript>
                <p class="small text-muted mt-1 mb-0">
                    <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                    Pratinjau tidak tersedia. Browser tidak mendukung pratinjau atau JavaScript nonaktif.
                </p>
            </noscript>
        </div>
    </div>
</div>
