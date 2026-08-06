@php
    $statuses = [\App\Enums\GalleryVideoStatus::Draft, \App\Enums\GalleryVideoStatus::Published];
    $video ??= null;
@endphp

<div class="row">
    {{-- Title --}}
    <div class="col-md-8 mb-3">
        <label for="title" class="form-label fw-medium">
            Judul Video <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="title" name="title"
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $video?->title ?? '') }}"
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
               value="{{ old('slug', $video?->slug ?? '') }}"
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

{{-- YouTube URL --}}
<div class="mb-3">
    <label for="youtube_url" class="form-label fw-medium">
        URL YouTube <span class="text-danger" aria-label="wajib">*</span>
    </label>
    <input type="url" id="youtube_url" name="youtube_url"
           class="form-control @error('youtube_url') is-invalid @enderror"
           value="{{ old('youtube_url', $video?->youtube_url ?? '') }}"
           required
           placeholder="https://www.youtube.com/watch?v=...">
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Masukkan URL video YouTube. Format yang didukung: <code>youtube.com/watch?v=</code>,
        <code>youtu.be/</code>, <code>youtube.com/embed/</code>, <code>youtube.com/shorts/</code>.
        Jangan masukkan kode iframe atau HTML.
    </div>
    @if ($video)
        <div class="mt-2 p-2 bg-light rounded small">
            <strong>ID Video:</strong> <code>{{ $video->youtube_id }}</code><br>
            <strong>URL Kanonikal:</strong> <code>{{ $video->youtube_url }}</code>
        </div>
    @endif
    @error('youtube_url')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

{{-- Description --}}
<div class="mb-3">
    <label for="description" class="form-label fw-medium">Deskripsi</label>
    <textarea id="description" name="description" rows="4"
              class="form-control @error('description') is-invalid @enderror"
              maxlength="5000">{{ old('description', $video?->description ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Deskripsi singkat tentang video ini.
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
                <option value="{{ $s->value }}" @selected(old('status', $video?->status?->value ?? '') === $s->value)>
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
                   @checked(old('is_featured', $video?->is_featured ?? false))>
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
               value="{{ old('sort_order', $video?->sort_order ?? 0) }}"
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
        {{ $video ? 'Simpan Perubahan' : 'Simpan Video' }}
    </button>
</div>