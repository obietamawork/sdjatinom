@php
    $statuses = [\App\Enums\GalleryAlbumStatus::Draft, \App\Enums\GalleryAlbumStatus::Published];
    $album ??= null;
@endphp

<div class="alert alert-info small" role="alert">
    <i class="fas fa-images me-1" aria-hidden="true"></i>
    Album tidak memakai satu upload gambar utama. Setelah album disimpan, gunakan tombol
    <strong>Kelola Foto</strong> untuk mengunggah banyak foto, memilih sampul album, dan menyiapkan foto yang layak tampil di carousel beranda.
</div>

<div class="row">
    {{-- Title --}}
    <div class="col-md-8 mb-3">
        <label for="title" class="form-label fw-medium">
            Judul Album <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="title" name="title"
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $album?->title ?? '') }}"
               required maxlength="255" autofocus>
        @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Slug --}}
    <div class="col-md-4 mb-3">
        <label for="slug" class="form-label fw-medium">Slug</label>
        <input type="text" id="slug" name="slug"
               class="form-control @error('slug') is-invalid @enderror"
               value="{{ old('slug', $album?->slug ?? '') }}"
               maxlength="255"
               placeholder="Kosongkan untuk dibuat otomatis">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Gunakan huruf kecil dan tanda hubung. Kosongkan untuk dibuat otomatis dari judul.
        </div>
        @error('slug')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Description --}}
<div class="mb-3">
    <label for="description" class="form-label fw-medium">Deskripsi</label>
    <textarea id="description" name="description" rows="4"
              class="form-control @error('description') is-invalid @enderror"
              maxlength="5000">{{ old('description', $album?->description ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Deskripsi singkat tentang album ini.
    </div>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    {{-- Status --}}
    <div class="col-md-4 mb-3">
        <label for="status" class="form-label fw-medium">
            Status <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            <option value="">Pilih status</option>
            @foreach ($statuses as $s)
                <option value="{{ $s->value }}" @selected(old('status', $album?->status?->value ?? '') === $s->value)>
                    {{ $s->label() }}
                </option>
            @endforeach
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Featured --}}
    <div class="col-md-4 mb-3">
        <label for="is_featured" class="form-label fw-medium">Featured</label>
        <div class="form-check form-switch mt-2">
            <input type="hidden" name="is_featured" value="0">
            <input type="checkbox" id="is_featured" name="is_featured" value="1"
                   class="form-check-input @error('is_featured') is-invalid @enderror"
                   role="switch"
                   @checked(old('is_featured', $album?->is_featured ?? false))>
            <label class="form-check-label" for="is_featured">Tampilkan sebagai unggulan</label>
        </div>
        @error('is_featured')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Sort Order --}}
    <div class="col-md-4 mb-3">
        <label for="sort_order" class="form-label fw-medium">Urutan</label>
        <input type="number" id="sort_order" name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $album?->sort_order ?? 0) }}"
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
        Simpan Album
    </button>
</div>
