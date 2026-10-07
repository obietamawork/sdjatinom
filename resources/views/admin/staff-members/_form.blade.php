@php
    $types = [\App\Enums\StaffMemberType::Teacher, \App\Enums\StaffMemberType::Staff];
    $staffMember ??= null;
@endphp

<div class="alert alert-info small" role="alert">
    <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
    Data yang dimasukkan hanya untuk profil profesional publik sekolah.
    <strong>Jangan</strong> memasukkan nomor identitas pribadi (NIK, NIP), kontak pribadi (nomor telepon, email, WhatsApp), alamat rumah, atau data sensitif lainnya.
</div>

<div class="row">
    {{-- Name --}}
    <div class="col-md-8 mb-3">
        <label for="name" class="form-label fw-medium">
            Nama <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="name" name="name"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $staffMember?->name ?? '') }}"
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
               value="{{ old('slug', $staffMember?->slug ?? '') }}"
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
    :model="$staffMember"
    label="Foto Profil"
    helpText="Opsional. Gunakan foto formal atau semi-formal yang layak tampil sebagai profil publik sekolah."
    idealDimensions="800 x 1000 piksel"
    idealRatio="4:5"
    minimumDimensions="480 x 600 piksel"
/>

<div class="row">
    {{-- Type --}}
    <div class="col-md-4 mb-3">
        <label for="type" class="form-label fw-medium">
            Jenis Personel <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror" required>
            <option value="">Pilih jenis</option>
            @foreach ($types as $t)
                <option value="{{ $t->value }}" @selected(old('type', $staffMember?->type?->value ?? '') === $t->value)>
                    {{ $t->label() }}
                </option>
            @endforeach
        </select>
        @error('type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Position --}}
    <div class="col-md-4 mb-3">
        <label for="position" class="form-label fw-medium">
            Jabatan <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="position" name="position"
               class="form-control @error('position') is-invalid @enderror"
               value="{{ old('position', $staffMember?->position ?? '') }}"
               required maxlength="255"
               placeholder="Contoh: Guru Kelas, Kepala Sekolah, Tata Usaha">
        @error('position')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Subject or Duty --}}
    <div class="col-md-4 mb-3">
        <label for="subject_or_duty" class="form-label fw-medium">Mata Pelajaran / Bidang Tugas</label>
        <input type="text" id="subject_or_duty" name="subject_or_duty"
               class="form-control @error('subject_or_duty') is-invalid @enderror"
               value="{{ old('subject_or_duty', $staffMember?->subject_or_duty ?? '') }}"
               maxlength="255"
               placeholder="Contoh: Matematika, Tata Usaha">
        @error('subject_or_duty')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row">
    {{-- Education --}}
    <div class="col-md-6 mb-3">
        <label for="education" class="form-label fw-medium">Pendidikan Terakhir</label>
        <input type="text" id="education" name="education"
               class="form-control @error('education') is-invalid @enderror"
               value="{{ old('education', $staffMember?->education ?? '') }}"
               maxlength="255"
               placeholder="Contoh: S1 Pendidikan Guru Sekolah Dasar">
        @error('education')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Sort Order --}}
    <div class="col-md-2 mb-3">
        <label for="sort_order" class="form-label fw-medium">Urutan</label>
        <input type="number" id="sort_order" name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $staffMember?->sort_order ?? 0) }}"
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

{{-- Bio --}}
<div class="mb-3">
    <label for="bio" class="form-label fw-medium">Bio Singkat</label>
    <textarea id="bio" name="bio" rows="5"
              class="form-control @error('bio') is-invalid @enderror"
              maxlength="5000">{{ old('bio', $staffMember?->bio ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Deskripsi singkat profesional. Gunakan teks biasa. Baris baru akan ditampilkan sebagai baris baru. Maksimal 5000 karakter.
    </div>
    @error('bio')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<x-admin.content-assistant-panel target="bio" altTarget="image_alt_text" />

<div class="row">
    {{-- Is Active --}}
    <div class="col-md-4 mb-3">
        <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="is_active" name="is_active" value="1"
                   class="form-check-input @error('is_active') is-invalid @enderror"
                   role="switch"
                   @checked(old('is_active', $staffMember?->is_active ?? true))>
            <label for="is_active" class="form-check-label fw-medium">Aktif</label>
            <div class="form-text small">
                <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                Nonaktifkan jika personel sudah tidak bertugas di sekolah.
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
                   @checked(old('is_public', $staffMember?->is_public ?? true))>
            <label for="is_public" class="form-check-label fw-medium">Tampilkan di Website</label>
            <div class="form-text small">
                <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                Profil hanya tampil publik jika aktif dan dicentang.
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
    <a href="{{ route('admin.staff-members.index') }}" class="btn btn-outline-secondary">
        Batal
    </a>
</div>
