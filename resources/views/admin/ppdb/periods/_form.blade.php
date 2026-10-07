@php $period ??= null; @endphp

<div class="row g-3">
    <div class="col-md-8">
        <label for="name" class="form-label fw-medium">Nama periode <span class="text-danger" aria-label="wajib">*</span></label>
        <input type="text" id="name" name="name" required maxlength="150" autofocus class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $period?->name) }}" placeholder="Contoh: PPDB Gelombang Utama">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="school_year" class="form-label fw-medium">Tahun ajaran <span class="text-danger" aria-label="wajib">*</span></label>
        <input type="text" id="school_year" name="school_year" required maxlength="9" class="form-control @error('school_year') is-invalid @enderror" value="{{ old('school_year', $period?->school_year) }}" placeholder="2026/2027">
        @error('school_year')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="description" class="form-label fw-medium">Deskripsi</label>
        <textarea id="description" name="description" rows="3" maxlength="5000" class="form-control @error('description') is-invalid @enderror">{{ old('description', $period?->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="requirements" class="form-label fw-medium">Persyaratan <span class="text-danger" aria-label="wajib">*</span></label>
        <textarea id="requirements" name="requirements" rows="6" required maxlength="5000" class="form-control @error('requirements') is-invalid @enderror" placeholder="Tuliskan satu persyaratan per baris.">{{ old('requirements', $period?->requirements) }}</textarea>
        @error('requirements')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="starts_at" class="form-label fw-medium">Mulai pendaftaran <span class="text-danger" aria-label="wajib">*</span></label>
        <input type="datetime-local" id="starts_at" name="starts_at" required class="form-control @error('starts_at') is-invalid @enderror" value="{{ old('starts_at', $period?->starts_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}">
        @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="ends_at" class="form-label fw-medium">Selesai pendaftaran <span class="text-danger" aria-label="wajib">*</span></label>
        <input type="datetime-local" id="ends_at" name="ends_at" required class="form-control @error('ends_at') is-invalid @enderror" value="{{ old('ends_at', $period?->ends_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}">
        @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="quota" class="form-label fw-medium">Kuota <span class="text-muted fw-normal">(opsional)</span></label>
        <input type="number" min="1" max="10000" id="quota" name="quota" class="form-control @error('quota') is-invalid @enderror" value="{{ old('quota', $period?->quota) }}">
        @error('quota')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <input type="hidden" name="is_active" value="0">
        <div class="form-check form-switch">
            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" @checked(old('is_active', $period?->is_active ?? false))>
            <label class="form-check-label fw-medium" for="is_active">Jadikan periode aktif</label>
        </div>
        <div class="form-text">Mengaktifkan periode ini akan menonaktifkan periode aktif lainnya.</div>
    </div>
</div>

<hr class="my-4">
<div class="d-flex gap-2"><button class="btn btn-primary" type="submit"><i class="fas fa-save me-1" aria-hidden="true"></i> Simpan</button><a href="{{ route('admin.ppdb.periods.index') }}" class="btn btn-outline-secondary">Batal</a></div>
