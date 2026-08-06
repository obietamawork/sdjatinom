<div class="row">
    {{-- Name --}}
    <div class="col-md-8 mb-3">
        <label for="name" class="form-label fw-medium">
            Nama <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="name" name="name"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $category->name ?? '') }}"
               required maxlength="150" autofocus>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Slug --}}
    <div class="col-md-4 mb-3">
        <label for="slug" class="form-label fw-medium">Slug</label>
        <input type="text" id="slug" name="slug"
               class="form-control @error('slug') is-invalid @enderror"
               value="{{ old('slug', $category->slug ?? '') }}"
               maxlength="180"
               placeholder="Kosongkan untuk dibuat otomatis">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Gunakan huruf kecil dan tanda hubung. Kosongkan untuk dibuat otomatis dari nama.
        </div>
        @error('slug')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Description --}}
<div class="mb-3">
    <label for="description" class="form-label fw-medium">Deskripsi</label>
    <textarea id="description" name="description" rows="3"
              class="form-control @error('description') is-invalid @enderror"
              maxlength="1000">{{ old('description', $category->description ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Deskripsi singkat tentang kategori ini.
    </div>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    {{-- Active Status --}}
    <div class="col-md-4 mb-3">
        <label for="is_active" class="form-label fw-medium">Status Aktif</label>
        <div class="form-check form-switch pt-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="is_active" name="is_active"
                   class="form-check-input @error('is_active') is-invalid @enderror"
                   value="1"
                   @checked(old('is_active', $category->is_active ?? true))>
            <label class="form-check-label" for="is_active">
                Kategori aktif
            </label>
        </div>
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Kategori nonaktif tidak muncul di berita publik.
        </div>
        @error('is_active')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Sort Order --}}
    <div class="col-md-4 mb-3">
        <label for="sort_order" class="form-label fw-medium">Urutan</label>
        <input type="number" id="sort_order" name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $category->sort_order ?? 0) }}"
               min="0" max="9999">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Semakin kecil angka, semakin awal posisinya.
        </div>
        @error('sort_order')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<hr class="my-4">

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1" aria-hidden="true"></i>
        Simpan
    </button>
    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1" aria-hidden="true"></i>
        Batal
    </a>
</div>