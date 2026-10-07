@php
    $statuses = [\App\Enums\AgendaStatus::Draft, \App\Enums\AgendaStatus::Published];
    $agenda ??= null;
@endphp

<div class="row">
    {{-- Title --}}
    <div class="col-md-8 mb-3">
        <label for="title" class="form-label fw-medium">
            Judul <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="title" name="title"
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $agenda?->title ?? '') }}"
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
               value="{{ old('slug', $agenda?->slug ?? '') }}"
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

{{-- Summary --}}
<div class="mb-3">
    <label for="summary" class="form-label fw-medium">Ringkasan</label>
    <textarea id="summary" name="summary" rows="2"
              class="form-control @error('summary') is-invalid @enderror"
              maxlength="500">{{ old('summary', $agenda?->summary ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Ringkasan singkat agenda (maksimal 500 karakter).
    </div>
    @error('summary')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<x-admin.content-image-fields
    :model="$agenda"
    label="Foto Utama Agenda"
    helpText="Opsional. Cocok untuk agenda besar seperti pentas, upacara, rapat wali murid, atau kegiatan sekolah."
    idealDimensions="1200 x 675 piksel"
    idealRatio="16:9"
    minimumDimensions="800 x 450 piksel"
/>

{{-- Description --}}
<div class="mb-3">
    <label for="description" class="form-label fw-medium">
        Deskripsi <span class="text-danger" aria-label="wajib">*</span>
    </label>
    <textarea id="description" name="description" rows="15"
              class="form-control @error('description') is-invalid @enderror"
              required>{{ old('description', $agenda?->description ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Gunakan teks biasa. Baris baru akan ditampilkan sebagai baris baru.
    </div>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<x-admin.content-assistant-panel target="description" titleTarget="title" altTarget="image_alt_text" />

{{-- Location --}}
<div class="mb-3">
    <label for="location" class="form-label fw-medium">Lokasi</label>
    <input type="text" id="location" name="location"
           class="form-control @error('location') is-invalid @enderror"
           value="{{ old('location', $agenda?->location ?? '') }}"
           maxlength="255"
           placeholder="Contoh: Ruang Guru, Lapangan, Aula">
    @error('location')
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
                <option value="{{ $s->value }}" @selected(old('status', $agenda?->status?->value ?? '') === $s->value)>
                    {{ $s->label() }}
                </option>
            @endforeach
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Starts At --}}
    <div class="col-md-4 mb-3">
        <label for="starts_at" class="form-label fw-medium">
            Waktu Mulai <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="datetime-local" id="starts_at" name="starts_at"
               class="form-control @error('starts_at') is-invalid @enderror"
               value="{{ old('starts_at', $agenda?->starts_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') ?? '') }}"
               required>
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Waktu dalam WIB (Asia/Jakarta).
        </div>
        @error('starts_at')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Ends At --}}
    <div class="col-md-4 mb-3">
        <label for="ends_at" class="form-label fw-medium">Waktu Selesai</label>
        <input type="datetime-local" id="ends_at" name="ends_at"
               class="form-control @error('ends_at') is-invalid @enderror"
               value="{{ old('ends_at', $agenda?->ends_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') ?? '') }}">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Waktu dalam WIB (Asia/Jakarta). Kosongkan jika belum diketahui.
        </div>
        @error('ends_at')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Featured --}}
<div class="mb-3">
    <div class="form-check form-switch">
        <input type="hidden" name="is_featured" value="0">
        <input type="checkbox" id="is_featured" name="is_featured"
               class="form-check-input @error('is_featured') is-invalid @enderror"
               value="1"
               @checked(old('is_featured', $agenda?->is_featured ?? false))>
        <label class="form-check-label fw-medium" for="is_featured">
            Featured <span class="text-muted fw-normal">— Tandai sebagai agenda unggulan</span>
        </label>
    </div>
    @error('is_featured')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<hr class="my-4">

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1" aria-hidden="true"></i>
        Simpan
    </button>
    <a href="{{ route('admin.agendas.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-times me-1" aria-hidden="true"></i>
        Batal
    </a>
</div>
