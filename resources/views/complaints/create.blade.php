@extends('layouts.public')

@section('title', 'Formulir Kritik dan Pengaduan')
@section('meta_description', 'Formulir resmi kritik, saran, dan pengaduan SD Negeri 1 Jatinom.')
@section('canonical', route('complaints.create'))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'Kritik dan Pengaduan', 'url' => route('complaints.index')],
        ['label' => 'Formulir'],
    ]" />
    <x-public.page-header
        title="Formulir Kritik dan Pengaduan"
        subtitle="Isi informasi yang diperlukan secara singkat, faktual, dan jelas"
        icon="fas fa-file-pen"
    />

    <form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data" class="ppdb-form complaint-form">
        @csrf
        <x-public.honeypot />

        <section class="ppdb-form__section" aria-labelledby="complaint-identity-title">
            <div class="ppdb-form__heading">
                <span>01</span>
                <div><h2 id="complaint-identity-title">Identitas Pelapor</h2><p>Anda bebas memilih untuk mengirim secara anonim.</p></div>
            </div>
            <fieldset>
                <legend class="form-label">Pilihan identitas <span aria-label="wajib">*</span></legend>
                <div class="complaint-choice-grid">
                    <label class="complaint-choice">
                        <input type="radio" name="is_anonymous" value="1" required @checked(old('is_anonymous', '1') === '1')>
                        <span><strong>Anonim</strong><small>Nama dan kontak tidak disimpan.</small></span>
                    </label>
                    <label class="complaint-choice">
                        <input type="radio" name="is_anonymous" value="0" required @checked(old('is_anonymous') === '0')>
                        <span><strong>Cantumkan identitas</strong><small>Nama wajib; email tetap opsional.</small></span>
                    </label>
                </div>
                @error('is_anonymous')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            </fieldset>
            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <label for="name" class="form-label">Nama <span class="text-muted">(isi jika tidak anonim)</span></label>
                    <input type="text" id="name" name="name" maxlength="150" autocomplete="name"
                           class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="contact" class="form-label">Email tindak lanjut <span class="text-muted">(opsional)</span></label>
                    <input type="email" id="contact" name="contact" maxlength="150" autocomplete="email"
                           class="form-control @error('contact') is-invalid @enderror" value="{{ old('contact') }}"
                           aria-describedby="contact-help">
                    <small id="contact-help" class="form-text">Jika diisi, nomor tiket, kode pelacakan, dan pembaruan status dikirim melalui email.</small>
                    @error('contact')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>

        <section class="ppdb-form__section" aria-labelledby="complaint-report-title">
            <div class="ppdb-form__heading">
                <span>02</span>
                <div><h2 id="complaint-report-title">Isi Laporan</h2><p>Laporan asli akan disimpan apa adanya dan tidak dapat diubah oleh admin.</p></div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="submission_type" class="form-label">Jenis masukan <span aria-label="wajib">*</span></label>
                    <select id="submission_type" name="submission_type" required class="form-select @error('submission_type') is-invalid @enderror">
                        <option value="">Pilih jenis</option>
                        @foreach ($submissionTypes as $type)
                            <option value="{{ $type->value }}" @selected(old('submission_type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    @error('submission_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="category" class="form-label">Kategori <span aria-label="wajib">*</span></label>
                    <select id="category" name="category" required class="form-select @error('category') is-invalid @enderror">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ $category->label() }}</option>
                        @endforeach
                    </select>
                    @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="title" class="form-label">Judul laporan <span aria-label="wajib">*</span></label>
                    <input type="text" id="title" name="title" required minlength="5" maxlength="180"
                           class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}">
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="chronology" class="form-label">Kronologi atau isi masukan <span aria-label="wajib">*</span></label>
                    <textarea id="chronology" name="chronology" required minlength="20" maxlength="5000" rows="8"
                              class="form-control @error('chronology') is-invalid @enderror"
                              aria-describedby="chronology-help">{{ old('chronology') }}</textarea>
                    <small id="chronology-help" class="form-text">Jelaskan apa yang terjadi, waktu atau lokasi bila relevan, serta dampaknya. Maksimal 5.000 karakter.</small>
                    @error('chronology')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>

        <section class="ppdb-form__section" aria-labelledby="complaint-attachment-title">
            <div class="ppdb-form__heading">
                <span>03</span>
                <div><h2 id="complaint-attachment-title">Lampiran dan Pernyataan</h2><p>Lampiran bersifat opsional dan disimpan di penyimpanan privat.</p></div>
            </div>
            <div class="ppdb-upload-notice">
                <i class="fas fa-shield-halved" aria-hidden="true"></i>
                <p><strong>Format:</strong> PDF, JPG, JPEG, PNG, atau WebP. <strong>Maksimum:</strong> {{ round(config('complaints.attachments.max_size_kb', 8192) / 1024) }} MB. Jangan unggah data pribadi yang tidak diperlukan.</p>
            </div>
            <div class="mb-4">
                <label for="attachment" class="form-label">Lampiran <span class="text-muted">(opsional)</span></label>
                <input type="file" id="attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp"
                       class="form-control @error('attachment') is-invalid @enderror">
                @error('attachment')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-check complaint-acknowledgement">
                <input class="form-check-input @error('acknowledgement') is-invalid @enderror" type="checkbox" value="1"
                       id="acknowledgement" name="acknowledgement" required @checked(old('acknowledgement'))>
                <label class="form-check-label" for="acknowledgement">Saya menyatakan laporan ini disampaikan dengan itikad baik dan memahami bahwa sekolah perlu memverifikasi informasi sebelum mengambil tindakan.</label>
                @error('acknowledgement')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </section>

        <div class="ppdb-form__actions">
            <a href="{{ route('complaints.index') }}" class="btn-public-ghost"><i class="fas fa-arrow-left" aria-hidden="true"></i> Kembali</a>
            <button type="submit" class="btn-public-primary"><i class="fas fa-paper-plane" aria-hidden="true"></i> Kirim Laporan</button>
        </div>
    </form>
@endsection
