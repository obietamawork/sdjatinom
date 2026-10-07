@php
    $categories = \App\Enums\AchievementCategory::cases();
    $levels = \App\Enums\AchievementLevel::cases();
    $recipientTypes = \App\Enums\AchievementRecipientType::cases();
    $statuses = [\App\Enums\AchievementStatus::Draft, \App\Enums\AchievementStatus::Published];
    $achievement ??= null;
@endphp

<div class="alert alert-info small" role="alert">
    <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
    Data yang dimasukkan hanya untuk informasi prestasi publik sekolah.
    <strong>Jangan</strong> memasukkan NIK, NISN, NIP, alamat, nomor telepon, email pribadi, atau data identitas sensitif lainnya.
    Nama penerima hanya boleh ditampilkan setelah ada persetujuan sekolah/orang tua sesuai kebijakan.
</div>

<div class="row">
    {{-- Title --}}
    <div class="col-md-8 mb-3">
        <label for="title" class="form-label fw-medium">
            Judul Prestasi <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="text" id="title" name="title"
               class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $achievement?->title ?? '') }}"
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
               value="{{ old('slug', $achievement?->slug ?? '') }}"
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

<x-admin.content-image-fields
    :model="$achievement"
    label="Foto Prestasi"
    helpText="Opsional. Gunakan foto piala, piagam, kegiatan lomba, atau dokumentasi resmi yang sudah layak dipublikasikan."
    idealDimensions="1200 x 900 piksel"
    idealRatio="4:3"
    minimumDimensions="800 x 600 piksel"
/>

<div class="row">
    {{-- Category --}}
    <div class="col-md-4 mb-3">
        <label for="category" class="form-label fw-medium">
            Kategori <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $c)
                <option value="{{ $c->value }}" @selected(old('category', $achievement?->category?->value ?? '') === $c->value)>
                    {{ $c->label() }}
                </option>
            @endforeach
        </select>
        @error('category')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Level --}}
    <div class="col-md-4 mb-3">
        <label for="level" class="form-label fw-medium">
            Tingkat <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="level" name="level" class="form-select @error('level') is-invalid @enderror" required>
            <option value="">Pilih tingkat</option>
            @foreach ($levels as $l)
                <option value="{{ $l->value }}" @selected(old('level', $achievement?->level?->value ?? '') === $l->value)>
                    {{ $l->label() }}
                </option>
            @endforeach
        </select>
        @error('level')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Recipient Type --}}
    <div class="col-md-4 mb-3">
        <label for="recipient_type" class="form-label fw-medium">
            Jenis Penerima <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="recipient_type" name="recipient_type" class="form-select @error('recipient_type') is-invalid @enderror" required>
            <option value="">Pilih jenis penerima</option>
            @foreach ($recipientTypes as $rt)
                <option value="{{ $rt->value }}" @selected(old('recipient_type', $achievement?->recipient_type?->value ?? '') === $rt->value)>
                    {{ $rt->label() }}
                </option>
            @endforeach
        </select>
        @error('recipient_type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row">
    {{-- Recipient Name --}}
    <div class="col-md-6 mb-3">
        <label for="recipient_name" class="form-label fw-medium">Nama Penerima</label>
        <input type="text" id="recipient_name" name="recipient_name"
               class="form-control @error('recipient_name') is-invalid @enderror"
               value="{{ old('recipient_name', $achievement?->recipient_name ?? '') }}"
               maxlength="255"
               placeholder="Contoh: Nama siswa, guru, atau tim">
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Nama hanya akan ditampilkan publik jika opsi di bawah dicentang.
        </div>
        @error('recipient_name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Show Recipient Name --}}
    <div class="col-md-6 mb-3">
        <div class="form-check form-switch mt-4">
            <input type="hidden" name="show_recipient_name" value="0">
            <input type="checkbox" id="show_recipient_name" name="show_recipient_name" value="1"
                   class="form-check-input @error('show_recipient_name') is-invalid @enderror"
                   role="switch"
                   @checked(old('show_recipient_name', $achievement?->show_recipient_name ?? false))>
            <label for="show_recipient_name" class="form-check-label fw-medium">
                Tampilkan Nama Penerima
            </label>
            <div class="form-text small">
                <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                Centang untuk menampilkan nama penerima di halaman publik.
                Nama siswa hanya boleh dipublikasikan setelah ada persetujuan sekolah/orang tua sesuai kebijakan.
            </div>
        </div>
        @error('show_recipient_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- Organizer --}}
<div class="mb-3">
    <label for="organizer" class="form-label fw-medium">Penyelenggara</label>
    <input type="text" id="organizer" name="organizer"
           class="form-control @error('organizer') is-invalid @enderror"
           value="{{ old('organizer', $achievement?->organizer ?? '') }}"
           maxlength="255"
           placeholder="Contoh: Kemdikbud, Dinas Pendidikan, Panitia Lomba">
    @error('organizer')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    {{-- Achievement Date --}}
    <div class="col-md-4 mb-3">
        <label for="achievement_date" class="form-label fw-medium">
            Tanggal Prestasi <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <input type="date" id="achievement_date" name="achievement_date"
               class="form-control @error('achievement_date') is-invalid @enderror"
               value="{{ old('achievement_date', $achievement?->achievement_date?->format('Y-m-d') ?? '') }}"
               required>
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Tanggal saat prestasi diraih.
        </div>
        @error('achievement_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Sort Order --}}
    <div class="col-md-2 mb-3">
        <label for="sort_order" class="form-label fw-medium">Urutan</label>
        <input type="number" id="sort_order" name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $achievement?->sort_order ?? 0) }}"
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

{{-- Summary --}}
<div class="mb-3">
    <label for="summary" class="form-label fw-medium">Ringkasan</label>
    <textarea id="summary" name="summary" rows="2"
              class="form-control @error('summary') is-invalid @enderror"
              maxlength="500">{{ old('summary', $achievement?->summary ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Ringkasan singkat prestasi (maksimal 500 karakter).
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
              maxlength="5000">{{ old('description', $achievement?->description ?? '') }}</textarea>
    <div class="form-text small">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
        Gunakan teks biasa. Baris baru akan ditampilkan sebagai baris baru. Maksimal 5000 karakter.
    </div>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<x-admin.content-assistant-panel target="description" titleTarget="title" altTarget="image_alt_text" />

<div class="row">
    {{-- Status --}}
    <div class="col-md-4 mb-3">
        <label for="status" class="form-label fw-medium">
            Status <span class="text-danger" aria-label="wajib">*</span>
        </label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            <option value="">Pilih status</option>
            @foreach ($statuses as $s)
                <option value="{{ $s->value }}" @selected(old('status', $achievement?->status?->value ?? '') === $s->value)>
                    {{ $s->label() }}
                </option>
            @endforeach
        </select>
        <div class="form-text small">
            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
            Prestasi hanya tampil publik jika status "Terbit".
        </div>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Is Featured --}}
    <div class="col-md-3 mb-3">
        <div class="form-check form-switch mt-4">
            <input type="hidden" name="is_featured" value="0">
            <input type="checkbox" id="is_featured" name="is_featured" value="1"
                   class="form-check-input @error('is_featured') is-invalid @enderror"
                   role="switch"
                   @checked(old('is_featured', $achievement?->is_featured ?? false))>
            <label for="is_featured" class="form-check-label fw-medium">Featured</label>
            <div class="form-text small">
                <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                Prestasi unggulan muncul di urutan atas.
            </div>
        </div>
        @error('is_featured')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    {{-- Is Public --}}
    <div class="col-md-3 mb-3">
        <div class="form-check form-switch mt-4">
            <input type="hidden" name="is_public" value="0">
            <input type="checkbox" id="is_public" name="is_public" value="1"
                   class="form-check-input @error('is_public') is-invalid @enderror"
                   role="switch"
                   @checked(old('is_public', $achievement?->is_public ?? true))>
            <label for="is_public" class="form-check-label fw-medium">Tampilkan di Website</label>
            <div class="form-text small">
                <i class="fas fa-info-circle me-1" aria-hidden="true"></i>
                Prestasi hanya tampil publik jika Terbit dan dicentang.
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
    <a href="{{ route('admin.achievements.index') }}" class="btn btn-outline-secondary">
        Batal
    </a>
</div>
