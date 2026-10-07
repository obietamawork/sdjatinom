@php
    $statuses = [\App\Enums\PageStatus::Draft, \App\Enums\PageStatus::Published];
@endphp

<div class="row">
    {{-- Title --}}
    <div class="col-md-8 mb-3">
        <label for="title" class="form-label fw-medium">
            Judul <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="title" name="title"
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $page->title ?? '') }}"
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
               value="{{ old('slug', $page->slug ?? '') }}"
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

<div class="row">
    {{-- Excerpt --}}
    <div class="col-12 mb-3">
        <label for="excerpt" class="form-label fw-medium">Ringkasan</label>
        <textarea id="excerpt" name="excerpt" rows="2"
                  class="form-control @error('excerpt') is-invalid @enderror"
                  maxlength="500">{{ old('excerpt', $page->excerpt ?? '') }}</textarea>
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Ringkasan singkat halaman (maksimal 500 karakter).
        </div>
        @error('excerpt')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Content --}}
<div class="mb-3">
    <label for="content" class="form-label fw-medium">
        Konten <span class="text-danger" aria-label="wajib">*</span>
    </label>
    <textarea id="content" name="content" rows="15"
              class="form-control @error('content') is-invalid @enderror"
              required>{{ old('content', $page->content ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Gunakan teks biasa. Baris baru akan ditampilkan sebagai baris baru.
    </div>
    @error('content')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<x-admin.content-assistant-panel target="content" titleTarget="title" />

<div class="row">
    {{-- Status --}}
    <div class="col-md-4 mb-3">
        <label for="status" class="form-label fw-medium">
            Status <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            <option value="">Pilih status</option>
            @foreach ($statuses as $s)
                <option value="{{ $s->value }}" @selected(old('status', $page->status->value ?? '') === $s->value)>
                    {{ $s->label() }}
                </option>
            @endforeach
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Show in Navigation --}}
    <div class="col-md-4 mb-3">
        <label for="show_in_navigation" class="form-label fw-medium">Tampilkan di Navigasi</label>
        <div class="form-check form-switch pt-2">
            <input type="hidden" name="show_in_navigation" value="0">
            <input type="checkbox" id="show_in_navigation" name="show_in_navigation"
                   class="form-check-input @error('show_in_navigation') is-invalid @enderror"
                   value="1"
                   @checked(old('show_in_navigation', $page->show_in_navigation ?? false))>
            <label class="form-check-label" for="show_in_navigation">
                Tampilkan di menu navigasi publik
            </label>
        </div>
        @error('show_in_navigation')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Sort Order --}}
    <div class="col-md-4 mb-3">
        <label for="sort_order" class="form-label fw-medium">Urutan Navigasi</label>
        <input type="number" id="sort_order" name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $page->sort_order ?? 0) }}"
               min="0" max="9999">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Semakin kecil angka, semakin awal posisinya di menu.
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
    <a href="{{ route('admin.pages.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1" aria-hidden="true"></i>
        Batal
    </a>
</div>
