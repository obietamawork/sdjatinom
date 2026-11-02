@extends('layouts.public')

@section('title', 'Formulir PPDB')
@section('meta_description', 'Formulir pendaftaran peserta didik baru SD Negeri 1 Jatinom.')
@section('canonical', route('ppdb.create'))

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'PPDB', 'url' => route('ppdb.index')],
        ['label' => 'Formulir'],
    ]" />
    <x-public.page-header
        title="Formulir PPDB"
        subtitle="{{ $period->name }} · Tahun Ajaran {{ $period->school_year }}"
        icon="fas fa-file-pen"
    />

    <nav class="ppdb-progress" aria-label="Tahapan pendaftaran">
        <span class="is-active"><b>1</b> Isi Data</span>
        <span><b>2</b> Tinjau</span>
        <span><b>3</b> Selesai</span>
    </nav>

    <form method="POST" action="{{ route('ppdb.store') }}" enctype="multipart/form-data" class="ppdb-form">
        @csrf
        <x-public.honeypot />

        <section class="ppdb-form__section" aria-labelledby="student-data-title">
            <div class="ppdb-form__heading">
                <span>01</span>
                <div><h2 id="student-data-title">Data Calon Siswa</h2><p>Isi sesuai dokumen kependudukan resmi.</p></div>
            </div>
            <div class="row g-3">
                <div class="col-12">
                    <label for="full_name" class="form-label">Nama lengkap <span aria-label="wajib">*</span></label>
                    <input type="text" id="full_name" name="full_name" required maxlength="150"
                           autocomplete="name" class="form-control @error('full_name') is-invalid @enderror"
                           value="{{ old('full_name', $draft?->full_name) }}">
                    @error('full_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="nisn" class="form-label">NISN <span class="text-muted">(jika sudah memiliki)</span></label>
                    <input type="text" inputmode="numeric" id="nisn" name="nisn" maxlength="10"
                           class="form-control @error('nisn') is-invalid @enderror" value="{{ old('nisn', $draft?->nisn) }}">
                    @error('nisn')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="nik" class="form-label">NIK <span aria-label="wajib">*</span></label>
                    <input type="text" inputmode="numeric" id="nik" name="nik" required maxlength="16"
                           class="form-control @error('nik') is-invalid @enderror" value="{{ old('nik', $draft?->nik) }}">
                    @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="gender" class="form-label">Jenis kelamin <span aria-label="wajib">*</span></label>
                    <select id="gender" name="gender" required class="form-select @error('gender') is-invalid @enderror">
                        <option value="">Pilih</option>
                        <option value="L" @selected(old('gender', $draft?->gender) === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('gender', $draft?->gender) === 'P')>Perempuan</option>
                    </select>
                    @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="birth_place" class="form-label">Tempat lahir <span aria-label="wajib">*</span></label>
                    <input type="text" id="birth_place" name="birth_place" required maxlength="100"
                           class="form-control @error('birth_place') is-invalid @enderror" value="{{ old('birth_place', $draft?->birth_place) }}">
                    @error('birth_place')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="birth_date" class="form-label">Tanggal lahir <span aria-label="wajib">*</span></label>
                    <input type="date" id="birth_date" name="birth_date" required max="{{ now()->toDateString() }}"
                           class="form-control @error('birth_date') is-invalid @enderror"
                           value="{{ old('birth_date', $draft?->birth_date?->format('Y-m-d')) }}">
                    @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="address" class="form-label">Alamat lengkap <span aria-label="wajib">*</span></label>
                    <textarea id="address" name="address" required maxlength="2000" rows="3"
                              class="form-control @error('address') is-invalid @enderror">{{ old('address', $draft?->address) }}</textarea>
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="previous_school" class="form-label">Asal TK/RA <span class="text-muted">(opsional)</span></label>
                    <input type="text" id="previous_school" name="previous_school" maxlength="150"
                           class="form-control @error('previous_school') is-invalid @enderror" value="{{ old('previous_school', $draft?->previous_school) }}">
                    @error('previous_school')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>

        <section class="ppdb-form__section" aria-labelledby="guardian-data-title">
            <div class="ppdb-form__heading">
                <span>02</span>
                <div><h2 id="guardian-data-title">Data Orang Tua/Wali</h2><p>Kontak digunakan sekolah untuk komunikasi proses PPDB.</p></div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="guardian_name" class="form-label">Nama orang tua/wali <span aria-label="wajib">*</span></label>
                    <input type="text" id="guardian_name" name="guardian_name" required maxlength="150" autocomplete="name"
                           class="form-control @error('guardian_name') is-invalid @enderror" value="{{ old('guardian_name', $draft?->guardian_name) }}">
                    @error('guardian_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="guardian_relationship" class="form-label">Hubungan <span aria-label="wajib">*</span></label>
                    <select id="guardian_relationship" name="guardian_relationship" required class="form-select @error('guardian_relationship') is-invalid @enderror">
                        <option value="">Pilih</option>
                        @foreach (['Ayah', 'Ibu', 'Wali'] as $relationship)
                            <option value="{{ $relationship }}" @selected(old('guardian_relationship', $draft?->guardian_relationship) === $relationship)>{{ $relationship }}</option>
                        @endforeach
                    </select>
                    @error('guardian_relationship')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="guardian_phone" class="form-label">Nomor telepon/WhatsApp <span aria-label="wajib">*</span></label>
                    <input type="tel" id="guardian_phone" name="guardian_phone" required maxlength="30" autocomplete="tel"
                           class="form-control @error('guardian_phone') is-invalid @enderror" value="{{ old('guardian_phone', $draft?->guardian_phone) }}">
                    @error('guardian_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="guardian_email" class="form-label">Email <span class="text-muted">(opsional)</span></label>
                    <input type="email" id="guardian_email" name="guardian_email" maxlength="255" autocomplete="email"
                           class="form-control @error('guardian_email') is-invalid @enderror" value="{{ old('guardian_email', $draft?->guardian_email) }}">
                    @error('guardian_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>

        <section class="ppdb-form__section" aria-labelledby="document-data-title">
            <div class="ppdb-form__heading">
                <span>03</span>
                <div><h2 id="document-data-title">Dokumen Persyaratan</h2><p>Berkas disimpan privat dan hanya dapat diakses administrator sekolah.</p></div>
            </div>
            <div class="ppdb-upload-notice">
                <i class="fas fa-shield-halved" aria-hidden="true"></i>
                <p><strong>Format:</strong> PDF, JPG, JPEG, PNG, atau WebP. <strong>Maksimum:</strong> {{ round(config('ppdb.documents.max_size_kb', 8192) / 1024) }} MB per berkas. Pastikan dokumen terbaca jelas dan tidak terpotong.</p>
            </div>
            @foreach ([
                'family_card' => ['label' => 'Kartu Keluarga', 'type' => \App\Enums\PpdbDocumentType::FamilyCard],
                'birth_certificate' => ['label' => 'Akta Kelahiran', 'type' => \App\Enums\PpdbDocumentType::BirthCertificate],
            ] as $name => $document)
                @php $existing = $draft?->documents?->firstWhere('type', $document['type']); @endphp
                <div class="mb-4">
                    <label for="{{ $name }}" class="form-label">{{ $document['label'] }} @unless($existing)<span aria-label="wajib">*</span>@endunless</label>
                    @if ($existing)
                        <p class="ppdb-existing-file"><i class="fas fa-check-circle" aria-hidden="true"></i> Tersimpan: {{ $existing->original_name }}. Pilih berkas baru hanya jika ingin mengganti.</p>
                    @endif
                    <input type="file" id="{{ $name }}" name="{{ $name }}" accept=".pdf,.jpg,.jpeg,.png,.webp"
                           @required(! $existing) class="form-control @error($name) is-invalid @enderror">
                    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </section>

        <div class="ppdb-form__actions">
            <a href="{{ route('ppdb.index') }}" class="btn-public-ghost"><i class="fas fa-arrow-left" aria-hidden="true"></i> Kembali</a>
            <button type="submit" class="btn-public-primary"><i class="fas fa-floppy-disk" aria-hidden="true"></i> Simpan dan Tinjau</button>
        </div>
    </form>
@endsection
