@php
    $categories = \App\Enums\DownloadCategory::cases();
    $statuses = [\App\Enums\DownloadStatus::Draft, \App\Enums\DownloadStatus::Published];
    $download ??= null;
@endphp

<div class="alert alert-info small" role="alert">
    <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
    <strong>Ketentuan upload file:</strong>
    <ul class="mb-0 mt-1">
        <li>Format yang diterima: <strong>PDF, DOCX, XLSX, PPTX, CSV</strong>.</li>
        <li>Ukuran maksimal: <strong>{{ round(config('downloads.max_kb', 10240) / 1024, 1) }} MB</strong>.</li>
        <li>File akan tersedia untuk publik setelah <strong>dipublikasikan</strong>.</li>
        <li>Nama file asli akan diacak di server untuk keamanan.</li>
        <li><strong>Jangan</strong> mengunggah dokumen sensitif atau pribadi (KTP, KK, akta, data siswa, dll).</li>
    </ul>
</div>

<div class="row">
    {{-- Title --}}
    <div class="col-md-8 mb-3">
        <label for="title" class="form-label fw-medium">
            Judul Unduhan <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="title" name="title"
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $download?->title ?? '') }}"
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
               value="{{ old('slug', $download?->slug ?? '') }}"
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
    {{-- Category --}}
    <div class="col-md-6 mb-3">
        <label for="category" class="form-label fw-medium">
            Kategori <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $c)
                <option value="{{ $c->value }}" @selected(old('category', $download?->category?->value ?? '') === $c->value)>
                    {{ $c->label() }}
                </option>
            @endforeach
        </select>
        @error('category')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Sort Order --}}
    <div class="col-md-2 mb-3">
        <label for="sort_order" class="form-label fw-medium">Urutan</label>
        <input type="number" id="sort_order" name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $download?->sort_order ?? 0) }}"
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

{{-- Description --}}
<div class="mb-3">
    <label for="description" class="form-label fw-medium">Deskripsi</label>
    <textarea id="description" name="description" rows="4"
              class="form-control @error('description') is-invalid @enderror"
              maxlength="5000">{{ old('description', $download?->description ?? '') }}</textarea>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<x-admin.content-assistant-panel target="description" titleTarget="title" />

{{-- Existing file metadata --}}
@if ($download)
    <div class="mb-3 p-3 bg-light rounded">
        <p class="small fw-medium mb-1">File saat ini:</p>
        <p class="small mb-0 text-muted">
            <i class="fas fa-file me-1" aria-hidden="true"></i>
            {{ $download->original_name }}
            ({{ $download->formattedSize() }}, .{{ $download->extension }})
        </p>
        <p class="small text-muted mb-0">
            <i class="fas fa-download me-1" aria-hidden="true"></i>
            Diunduh {{ number_format($download->download_count) }} kali
        </p>
    </div>
@endif

{{-- File --}}
<div class="mb-3">
    <label for="file" class="form-label fw-medium">
        File @if (!$download)<span class="text-danger" aria-label="wajib">*</span>@endif
    </label>
    <input type="file" id="file" name="file"
           class="form-control @error('file') is-invalid @enderror"
           accept=".pdf,.docx,.xlsx,.pptx,.csv"
           @if (!$download) required @endif>
    @if ($download)
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Kosongkan jika tidak ingin mengganti file.
        </div>
    @endif
    @error('file')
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
                <option value="{{ $s->value }}" @selected(old('status', $download?->status?->value ?? '') === $s->value)>
                    {{ $s->label() }}
                </option>
            @endforeach
        </select>
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Draf tidak dapat diakses publik.
            Halaman publik hanya menampilkan unduhan yang sudah terbit.
        </div>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1" aria-hidden="true"></i>
        {{ $download ? 'Perbarui Unduhan' : 'Simpan Unduhan' }}
    </button>
    <a href="{{ route('admin.downloads.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>