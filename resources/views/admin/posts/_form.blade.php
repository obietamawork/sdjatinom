@php
    $statuses = [\App\Enums\PostStatus::Draft, \App\Enums\PostStatus::Published];
@endphp

<div class="row">
    {{-- Category --}}
    <div class="col-md-6 mb-3">
        <label for="category_id" class="form-label fw-medium">
            Kategori <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="category_id" name="category_id"
                class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected(old('category_id', $post->category_id ?? '') == $cat->id)>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Status --}}
    <div class="col-md-3 mb-3">
        <label for="status" class="form-label fw-medium">
            Status <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            <option value="">Pilih status</option>
            @foreach ($statuses as $s)
                <option value="{{ $s->value }}" @selected(old('status', $post->status->value ?? '') === $s->value)>
                    {{ $s->label() }}
                </option>
            @endforeach
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Featured --}}
    <div class="col-md-3 mb-3">
        <label for="is_featured" class="form-label fw-medium">Unggulan</label>
        <div class="form-check form-switch pt-2">
            <input type="hidden" name="is_featured" value="0">
            <input type="checkbox" id="is_featured" name="is_featured"
                   class="form-check-input @error('is_featured') is-invalid @enderror"
                   value="1"
                   @checked(old('is_featured', $post->is_featured ?? false))>
            <label class="form-check-label" for="is_featured">
                Tandai sebagai berita unggulan
            </label>
        </div>
        @error('is_featured')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row">
    {{-- Title --}}
    <div class="col-md-8 mb-3">
        <label for="title" class="form-label fw-medium">
            Judul <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="title" name="title"
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $post->title ?? '') }}"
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
               value="{{ old('slug', $post->slug ?? '') }}"
               maxlength="255"
               placeholder="Kosongkan untuk dibuat otomatis">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Gunakan huruf kecil dan tanda hubung.
        </div>
        @error('slug')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Excerpt --}}
<div class="mb-3">
    <label for="excerpt" class="form-label fw-medium">Ringkasan</label>
    <textarea id="excerpt" name="excerpt" rows="2"
              class="form-control @error('excerpt') is-invalid @enderror"
              maxlength="500">{{ old('excerpt', $post->excerpt ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Ringkasan singkat berita (maksimal 500 karakter).
    </div>
    @error('excerpt')
        <div class="invalid-feedback">{{ $message }}</div>
@enderror
</div>

<x-admin.content-image-fields
    :model="$post"
    label="Foto Utama Berita"
    helpText="Opsional. Foto ini tampil di kartu berita, detail berita, dan pratinjau publik jika tersedia."
    idealDimensions="1200 x 675 piksel"
    idealRatio="16:9"
    minimumDimensions="800 x 450 piksel"
/>

{{-- Content --}}
<div class="mb-3">
    <label for="content" class="form-label fw-medium">
        Konten <span class="text-danger" aria-label="wajib">*</span>
    </label>
    <textarea id="content" name="content" rows="15"
              class="form-control @error('content') is-invalid @enderror"
              required>{{ old('content', $post->content ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Gunakan teks biasa. Baris baru akan ditampilkan sebagai baris baru.
    </div>
    @error('content')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<x-admin.content-assistant-panel target="content" titleTarget="title" altTarget="image_alt_text" />

<hr class="my-4">

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1" aria-hidden="true"></i>
        Simpan
    </button>
    <a href="{{ route('admin.posts.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1" aria-hidden="true"></i>
        Batal
    </a>
</div>
