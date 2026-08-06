@php
    $photo ??= null;
@endphp

<x-admin.image-upload-field
    name="image"
    label="Gambar"
    :required="$photo === null"
    :existingImageUrl="$photo?->imageUrl()"
    acceptedFormats="JPG, JPEG, PNG, atau WebP"
    idealDimensions="1600 × 1200 piksel (landscape) atau 1200 × 1600 piksel (portrait)"
    idealRatio="4:3 (landscape) atau 3:4 (portrait)"
    minimumDimensions="800 × 600 piksel"
    :conversionNotice="true"
    :thumbnailNotice="true"
/>

<div class="alert alert-warning small" role="alert">
    <i class="fas fa-images me-1" aria-hidden="true"></i>
    Foto ini hanya untuk album galeri. Carousel beranda dikelola terpisah melalui menu Carousel Beranda.
</div>

<div class="row">
    {{-- Title --}}
    <div class="col-md-6 mb-3">
        <label for="title" class="form-label fw-medium">Judul</label>
        <input type="text" id="title" name="title"
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $photo?->title ?? '') }}"
               maxlength="255">
        @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Alt Text --}}
    <div class="col-md-6 mb-3">
        <label for="alt_text" class="form-label fw-medium">
            Teks Alternatif <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="alt_text" name="alt_text"
               class="form-control @error('alt_text') is-invalid @enderror"
               value="{{ old('alt_text', $photo?->alt_text ?? '') }}"
               required maxlength="160">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Deskripsi singkat gambar untuk aksesibilitas. Maksimal 160 karakter.
        </div>
        @error('alt_text')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Caption --}}
<div class="mb-3">
    <label for="caption" class="form-label fw-medium">Keterangan</label>
    <textarea id="caption" name="caption" rows="3"
              class="form-control @error('caption') is-invalid @enderror"
              maxlength="2000">{{ old('caption', $photo?->caption ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Keterangan tambahan yang akan ditampilkan bersama foto.
    </div>
    @error('caption')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    {{-- Is Public --}}
    <div class="col-md-4 mb-3">
        <label for="is_public" class="form-label fw-medium">Visibilitas</label>
        <div class="form-check form-switch mt-2">
            <input type="hidden" name="is_public" value="0">
            <input type="checkbox" id="is_public" name="is_public" value="1"
                   class="form-check-input @error('is_public') is-invalid @enderror"
                   role="switch"
                   @checked(old('is_public', $photo?->is_public ?? true))>
            <label class="form-check-label" for="is_public">Tampilkan di galeri publik</label>
        </div>
        @error('is_public')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Is Cover --}}
    <div class="col-md-4 mb-3">
        <label for="is_cover" class="form-label fw-medium">Cover Album</label>
        <div class="form-check form-switch mt-2">
            <input type="hidden" name="is_cover" value="0">
            <input type="checkbox" id="is_cover" name="is_cover" value="1"
                   class="form-check-input @error('is_cover') is-invalid @enderror"
                   role="switch"
                   @checked(old('is_cover', $photo?->is_cover ?? false))>
            <label class="form-check-label" for="is_cover">Jadikan sampul album</label>
        </div>
        @error('is_cover')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Sort Order --}}
    <div class="col-md-4 mb-3">
        <label for="sort_order" class="form-label fw-medium">Urutan</label>
        <input type="number" id="sort_order" name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $photo?->sort_order ?? 0) }}"
               min="0" max="9999">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Semakin kecil angka, semakin depan posisinya.
        </div>
        @error('sort_order')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="d-flex justify-content-end mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1" aria-hidden="true"></i>
        {{ $photo ? 'Simpan Perubahan' : 'Simpan Foto' }}
    </button>
</div>
