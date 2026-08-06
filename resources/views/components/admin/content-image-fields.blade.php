@props([
    'model' => null,
    'label' => 'Foto Utama',
    'helpText' => 'Opsional. Gunakan foto asli kegiatan/sekolah yang relevan dengan konten.',
    'idealDimensions' => '1200 x 675 piksel',
    'idealRatio' => '16:9',
    'minimumDimensions' => '800 x 450 piksel',
    'required' => false,
])

<div class="row">
    <div class="col-lg-7">
        <x-admin.image-upload-field
            name="image"
            :label="$label"
            :idealDimensions="$idealDimensions"
            :idealRatio="$idealRatio"
            :minimumDimensions="$minimumDimensions"
            :existingImageUrl="$model?->imageUrl()"
            :helpText="$helpText"
            :required="$required"
        />
    </div>
    <div class="col-lg-5 mb-3">
        <label for="image_alt_text" class="form-label fw-medium">
            Teks Alternatif Gambar
        </label>
        <input
            type="text"
            id="image_alt_text"
            name="image_alt_text"
            class="form-control @error('image_alt_text') is-invalid @enderror"
            value="{{ old('image_alt_text', $model?->image_alt_text ?? '') }}"
            maxlength="160"
            placeholder="Contoh: Siswa mengikuti kegiatan literasi di halaman sekolah"
        >
        <div class="form-text small">
            <i class="fas fa-universal-access me-1" aria-hidden="true"></i>
            Wajib saat mengunggah gambar baru. Jelaskan isi foto secara singkat, bukan nama file.
        </div>
        @error('image_alt_text')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
