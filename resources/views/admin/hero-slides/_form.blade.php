@php
    $slide ??= null;
@endphp

<div class="alert alert-info small" role="alert">
    <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
    Carousel beranda hanya untuk foto highlight utama. Foto dokumentasi kegiatan tetap dikelola melalui Album Galeri.
</div>

<div class="row">
    <div class="col-md-8 mb-3">
        <label for="title" class="form-label fw-medium">
            Judul Slide <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="title" name="title"
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $slide?->title ?? '') }}"
               required maxlength="255" autofocus>
        @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label for="sort_order" class="form-label fw-medium">Urutan</label>
        <input type="number" id="sort_order" name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $slide?->sort_order ?? 0) }}"
               min="0" max="9999">
        <div class="form-text small">Semakin kecil angka, semakin awal tampil.</div>
        @error('sort_order')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3">
    <label for="subtitle" class="form-label fw-medium">Subjudul</label>
    <textarea id="subtitle" name="subtitle" rows="3"
              class="form-control @error('subtitle') is-invalid @enderror"
              maxlength="300">{{ old('subtitle', $slide?->subtitle ?? '') }}</textarea>
    <div class="form-text small">Opsional. Gunakan kalimat singkat untuk menjelaskan sorotan slide.</div>
    @error('subtitle')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label for="button_label" class="form-label fw-medium">Label Tombol</label>
        <input type="text" id="button_label" name="button_label"
               class="form-control @error('button_label') is-invalid @enderror"
               value="{{ old('button_label', $slide?->button_label ?? '') }}"
               maxlength="80" placeholder="Contoh: Lihat Profil">
        @error('button_label')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-8 mb-3">
        <label for="button_url" class="form-label fw-medium">URL Tombol</label>
        <input type="text" id="button_url" name="button_url"
               class="form-control @error('button_url') is-invalid @enderror"
               value="{{ old('button_url', $slide?->button_url ?? '') }}"
               maxlength="255" placeholder="/halaman/profil-sekolah">
        <div class="form-text small">Opsional. Bisa memakai path internal seperti /berita atau URL lengkap.</div>
        @error('button_url')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<x-admin.content-image-fields
    :model="$slide"
    label="Gambar Carousel"
    helpText="Wajib untuk slide baru. Gunakan foto sekolah yang terang, lebar, dan layak menjadi highlight beranda."
    idealDimensions="1920 x 1080 piksel"
    idealRatio="16:9"
    minimumDimensions="1280 x 720 piksel"
    :required="$slide === null"
/>

<div class="mb-3">
    <div class="form-check form-switch">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" id="is_active" name="is_active" value="1"
               class="form-check-input @error('is_active') is-invalid @enderror"
               role="switch"
               @checked(old('is_active', $slide?->is_active ?? true))>
        <label for="is_active" class="form-check-label fw-medium">Aktif di Beranda</label>
        <div class="form-text small">Nonaktifkan jika slide belum siap tampil publik.</div>
    </div>
    @error('is_active')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1" aria-hidden="true"></i>
        Simpan
    </button>
    <a href="{{ route('admin.hero-slides.index') }}" class="btn btn-outline-secondary">
        Batal
    </a>
</div>
