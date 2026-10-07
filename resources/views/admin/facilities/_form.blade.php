@php
    $types = \App\Enums\FacilityType::cases();
    $conditions = \App\Enums\FacilityCondition::cases();
    $facility ??= null;
@endphp

<div class="alert alert-info small" role="alert">
    <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
    Data yang dimasukkan hanya untuk informasi sarana dan prasarana publik sekolah.
    <strong>Jangan</strong> memasukkan nomor aset, harga, sumber dana, vendor, atau data inventaris lainnya.
</div>

<div class="row">
    {{-- Name --}}
    <div class="col-md-8 mb-3">
        <label for="name" class="form-label fw-medium">
            Nama Fasilitas <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="name" name="name"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $facility?->name ?? '') }}"
               required maxlength="255" autofocus>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Slug --}}
    <div class="col-md-4 mb-3">
        <label for="slug" class="form-label fw-medium">Slug</label>
        <input type="text" id="slug" name="slug"
               class="form-control @error('slug') is-invalid @enderror"
               value="{{ old('slug', $facility?->slug ?? '') }}"
               maxlength="255"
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

<x-admin.content-image-fields
    :model="$facility"
    label="Foto Fasilitas"
    helpText="Opsional. Gunakan foto fasilitas sekolah yang jelas, terang, dan tidak menampilkan data inventaris sensitif."
    idealDimensions="1200 x 800 piksel"
    idealRatio="3:2"
    minimumDimensions="800 x 533 piksel"
/>

<div class="row">
    {{-- Type --}}
    <div class="col-md-4 mb-3">
        <label for="type" class="form-label fw-medium">
            Jenis Fasilitas <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror" required>
            <option value="">Pilih jenis</option>
            @foreach ($types as $t)
                <option value="{{ $t->value }}" @selected(old('type', $facility?->type?->value ?? '') === $t->value)>
                    {{ $t->label() }}
                </option>
            @endforeach
        </select>
        @error('type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Condition --}}
    <div class="col-md-4 mb-3">
        <label for="condition" class="form-label fw-medium">
            Kondisi <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="condition" name="condition" class="form-select @error('condition') is-invalid @enderror" required>
            <option value="">Pilih kondisi</option>
            @foreach ($conditions as $c)
                <option value="{{ $c->value }}" @selected(old('condition', $facility?->condition?->value ?? '') === $c->value)>
                    {{ $c->label() }}
                </option>
            @endforeach
        </select>
        @error('condition')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Location --}}
    <div class="col-md-4 mb-3">
        <label for="location" class="form-label fw-medium">Lokasi</label>
        <input type="text" id="location" name="location"
               class="form-control @error('location') is-invalid @enderror"
               value="{{ old('location', $facility?->location ?? '') }}"
               maxlength="255"
               placeholder="Contoh: Lantai 2, Barat, Depan">
        @error('location')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Summary --}}
<div class="mb-3">
    <label for="summary" class="form-label fw-medium">Ringkasan</label>
    <textarea id="summary" name="summary" rows="2"
              class="form-control @error('summary') is-invalid @enderror"
              maxlength="500">{{ old('summary', $facility?->summary ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Ringkasan singkat fasilitas (maksimal 500 karakter).
    </div>
    @error('summary')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

{{-- Description --}}
<div class="mb-3">
    <label for="description" class="form-label fw-medium">Deskripsi</label>
    <textarea id="description" name="description" rows="10"
              class="form-control @error('description') is-invalid @enderror"
              maxlength="5000">{{ old('description', $facility?->description ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Gunakan teks biasa. Baris baru akan ditampilkan sebagai baris baru. Maksimal 5000 karakter.
    </div>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<x-admin.content-assistant-panel target="description" titleTarget="name" altTarget="image_alt_text" />

<div class="row">
    {{-- Quantity --}}
    <div class="col-md-3 mb-3">
        <label for="quantity" class="form-label fw-medium">Jumlah</label>
        <input type="number" id="quantity" name="quantity"
               class="form-control @error('quantity') is-invalid @enderror"
               value="{{ old('quantity', $facility?->quantity ?? '') }}"
               min="0" max="9999" placeholder="0">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Jumlah unit fasilitas.
        </div>
        @error('quantity')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Sort Order --}}
    <div class="col-md-2 mb-3">
        <label for="sort_order" class="form-label fw-medium">Urutan</label>
        <input type="number" id="sort_order" name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $facility?->sort_order ?? 0) }}"
               min="0" max="9999">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Semakin kecil angka, semakin atas.
        </div>
        @error('sort_order')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row">
    {{-- Is Active --}}
    <div class="col-md-4 mb-3">
        <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="is_active" name="is_active" value="1"
                   class="form-check-input @error('is_active') is-invalid @enderror"
                   role="switch"
                   @checked(old('is_active', $facility?->is_active ?? true))>
            <label for="is_active" class="form-check-label fw-medium">Aktif</label>
            <div class="form-text small">
                <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                Nonaktifkan jika fasilitas sudah tidak tersedia.
            </div>
        </div>
        @error('is_active')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    {{-- Is Public --}}
    <div class="col-md-4 mb-3">
        <div class="form-check form-switch">
            <input type="hidden" name="is_public" value="0">
            <input type="checkbox" id="is_public" name="is_public" value="1"
                   class="form-check-input @error('is_public') is-invalid @enderror"
                   role="switch"
                   @checked(old('is_public', $facility?->is_public ?? true))>
            <label for="is_public" class="form-check-label fw-medium">Tampilkan di Website</label>
            <div class="form-text small">
                <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                Fasilitas hanya tampil publik jika aktif dan dicentang.
            </div>
        </div>
        @error('is_public')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1" aria-hidden="true"></i>
        Simpan
    </button>
    <a href="{{ route('admin.facilities.index') }}" class="btn btn-outline-secondary">
        Batal
    </a>
</div>
