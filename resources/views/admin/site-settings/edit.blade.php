@extends('layouts.admin')

@section('title', 'Pengaturan Situs — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Pengaturan Situs</h1>
            <p class="text-muted small mb-0">Identitas dan informasi kontak resmi website</p>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.site-settings.update') }}">
                @csrf
                @method('PUT')

                {{-- School Identity --}}
                <h5 class="fw-bold mb-3 border-bottom pb-2">Identitas Sekolah</h5>
                <div class="row mb-3">
                    <div class="col-md-6 mb-3">
                        <label for="school_name" class="form-label fw-medium">
                            Nama Sekolah <span class="text-danger" aria-label="wajib">*</span>
                        </label>
                        <input type="text" id="school_name" name="school_name"
                               class="form-control @error('school_name') is-invalid @enderror"
                               value="{{ old('school_name', $settings->school_name) }}"
                               required maxlength="255">
                        @error('school_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="school_short_name" class="form-label fw-medium">Nama Singkat</label>
                        <input type="text" id="school_short_name" name="school_short_name"
                               class="form-control @error('school_short_name') is-invalid @enderror"
                               value="{{ old('school_short_name', $settings->school_short_name) }}"
                               maxlength="100"
                               placeholder="Contoh: SDN 1 Jatinom">
                        @error('school_short_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="principal_name" class="form-label fw-medium">Kepala Sekolah</label>
                        <input type="text" id="principal_name" name="principal_name"
                               class="form-control @error('principal_name') is-invalid @enderror"
                               value="{{ old('principal_name', $settings->principal_name) }}"
                               maxlength="255"
                               placeholder="Nama lengkap kepala sekolah">
                        @error('principal_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="mb-3">
                    <label for="tagline" class="form-label fw-medium">Tagline</label>
                    <input type="text" id="tagline" name="tagline"
                           class="form-control @error('tagline') is-invalid @enderror"
                           value="{{ old('tagline', $settings->tagline) }}"
                           maxlength="255"
                           placeholder="Contoh: Unggul dalam Prestasi, Berkarakter, dan Berbudaya">
                    @error('tagline')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Contact --}}
                <h5 class="fw-bold mb-3 mt-4 border-bottom pb-2">Kontak</h5>
                <div class="mb-3">
                    <label for="address" class="form-label fw-medium">Alamat</label>
                    <textarea id="address" name="address" rows="3"
                              class="form-control @error('address') is-invalid @enderror"
                              maxlength="2000">{{ old('address', $settings->address) }}</textarea>
                    @error('address')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label for="phone" class="form-label fw-medium">Telepon</label>
                        <input type="text" id="phone" name="phone"
                               class="form-control @error('phone') is-invalid @enderror"
                               value="{{ old('phone', $settings->phone) }}"
                               maxlength="50"
                               placeholder="Nomor telepon resmi sekolah">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="email" class="form-label fw-medium">Email</label>
                        <input type="email" id="email" name="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email', $settings->email) }}"
                               maxlength="255"
                               placeholder="Email resmi sekolah">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="office_hours" class="form-label fw-medium">Jam Layanan</label>
                        <input type="text" id="office_hours" name="office_hours"
                               class="form-control @error('office_hours') is-invalid @enderror"
                               value="{{ old('office_hours', $settings->office_hours) }}"
                               maxlength="255"
                               placeholder="Contoh: Senin–Jumat, 07.00–14.00 WIB">
                        @error('office_hours')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Social Links --}}
                <h5 class="fw-bold mb-3 mt-4 border-bottom pb-2">Tautan</h5>
                <div class="row mb-3">
                    <div class="col-md-6 mb-3">
                        <label for="maps_url" class="form-label fw-medium">Google Maps</label>
                        <input type="url" id="maps_url" name="maps_url"
                               class="form-control @error('maps_url') is-invalid @enderror"
                               value="{{ old('maps_url', $settings->maps_url) }}"
                               maxlength="500"
                               placeholder="https://maps.google.com/...">
                        @error('maps_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="facebook_url" class="form-label fw-medium">Facebook</label>
                        <input type="url" id="facebook_url" name="facebook_url"
                               class="form-control @error('facebook_url') is-invalid @enderror"
                               value="{{ old('facebook_url', $settings->facebook_url) }}"
                               maxlength="500"
                               placeholder="https://facebook.com/...">
                        @error('facebook_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="instagram_url" class="form-label fw-medium">Instagram</label>
                        <input type="url" id="instagram_url" name="instagram_url"
                               class="form-control @error('instagram_url') is-invalid @enderror"
                               value="{{ old('instagram_url', $settings->instagram_url) }}"
                               maxlength="500"
                               placeholder="https://instagram.com/...">
                        @error('instagram_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="youtube_url" class="form-label fw-medium">YouTube</label>
                        <input type="url" id="youtube_url" name="youtube_url"
                               class="form-control @error('youtube_url') is-invalid @enderror"
                               value="{{ old('youtube_url', $settings->youtube_url) }}"
                               maxlength="500"
                               placeholder="https://youtube.com/@...">
                        @error('youtube_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Website --}}
                <h5 class="fw-bold mb-3 mt-4 border-bottom pb-2">Website</h5>
                <div class="mb-3">
                    <label for="meta_description" class="form-label fw-medium">Meta Description</label>
                    <textarea id="meta_description" name="meta_description" rows="2"
                              class="form-control @error('meta_description') is-invalid @enderror"
                              maxlength="255"
                              placeholder="Deskripsi singkat untuk hasil pencarian">{{ old('meta_description', $settings->meta_description) }}</textarea>
                    @error('meta_description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="footer_text" class="form-label fw-medium">Footer Text</label>
                    <textarea id="footer_text" name="footer_text" rows="2"
                              class="form-control @error('footer_text') is-invalid @enderror"
                              maxlength="2000"
                              placeholder="Teks yang muncul di footer website">{{ old('footer_text', $settings->footer_text) }}</textarea>
                    @error('footer_text')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="alert alert-warning small" role="alert">
                    <i class="fas fa-exclamation-triangle me-1" aria-hidden="true"></i>
                    <strong>Perhatian:</strong> Jangan memasukkan kata sandi, API key, atau data rahasia lainnya di sini. Pengaturan ini hanya untuk identitas dan kontak publik. Logo dan gambar akan ditambahkan pada fase pengembangan berikutnya.
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1" aria-hidden="true"></i>
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection