@extends('layouts.public')

@section('title', 'Tinjau Pendaftaran PPDB')
@section('meta_description', 'Tinjau dan kirim pendaftaran PPDB SD Negeri 1 Jatinom.')

@section('content')
    <x-public.breadcrumb :links="[
        ['label' => 'PPDB', 'url' => route('ppdb.index')],
        ['label' => 'Tinjau Pendaftaran'],
    ]" />
    <x-public.page-header
        title="Tinjau Pendaftaran"
        subtitle="Periksa seluruh data sebelum mengirim pendaftaran"
        icon="fas fa-clipboard-check"
    />

    <nav class="ppdb-progress" aria-label="Tahapan pendaftaran">
        <span class="is-complete"><b><i class="fas fa-check" aria-hidden="true"></i></b> Isi Data</span>
        <span class="is-active"><b>2</b> Tinjau</span>
        <span><b>3</b> Selesai</span>
    </nav>

    <div class="ppdb-review">
        <section aria-labelledby="review-student-title">
            <div class="ppdb-review__heading"><h2 id="review-student-title">Data Calon Siswa</h2><a href="{{ route('ppdb.create') }}">Edit data</a></div>
            <dl>
                <div><dt>Nama lengkap</dt><dd>{{ $draft->full_name }}</dd></div>
                <div><dt>NISN</dt><dd>{{ $draft->nisn ?: 'Belum memiliki' }}</dd></div>
                <div><dt>NIK</dt><dd>{{ $draft->nik }}</dd></div>
                <div><dt>Jenis kelamin</dt><dd>{{ $draft->genderLabel() }}</dd></div>
                <div><dt>Tempat, tanggal lahir</dt><dd>{{ $draft->birth_place }}, {{ $draft->birth_date->isoFormat('D MMMM YYYY') }}</dd></div>
                <div><dt>Alamat</dt><dd>{!! nl2br(e($draft->address)) !!}</dd></div>
                <div><dt>Asal TK/RA</dt><dd>{{ $draft->previous_school ?: '—' }}</dd></div>
            </dl>
        </section>
        <section aria-labelledby="review-guardian-title">
            <div class="ppdb-review__heading"><h2 id="review-guardian-title">Data Orang Tua/Wali</h2></div>
            <dl>
                <div><dt>Nama</dt><dd>{{ $draft->guardian_name }}</dd></div>
                <div><dt>Hubungan</dt><dd>{{ $draft->guardian_relationship }}</dd></div>
                <div><dt>Telepon</dt><dd>{{ $draft->guardian_phone }}</dd></div>
                <div><dt>Email</dt><dd>{{ $draft->guardian_email ?: '—' }}</dd></div>
            </dl>
        </section>
        <section aria-labelledby="review-documents-title">
            <div class="ppdb-review__heading"><h2 id="review-documents-title">Dokumen</h2></div>
            <ul class="ppdb-document-list">
                @foreach ($draft->documents as $document)
                    <li><i class="fas fa-file-shield" aria-hidden="true"></i><span><strong>{{ $document->type->label() }}</strong><small>{{ $document->original_name }}</small></span></li>
                @endforeach
            </ul>
        </section>
    </div>

    <form method="POST" action="{{ route('ppdb.submit') }}" class="ppdb-consent">
        @csrf
        <h2>Persetujuan dan Pengiriman</h2>
        <p>Data dan dokumen digunakan untuk proses PPDB, verifikasi administrasi, serta komunikasi resmi sekolah. Dokumen tidak dikirim kepada layanan AI. Anda dapat menghubungi sekolah untuk koreksi data.</p>
        <div class="form-check">
            <input class="form-check-input @error('consent') is-invalid @enderror" type="checkbox" value="1" id="consent" name="consent" required>
            <label class="form-check-label" for="consent">Saya menyatakan data yang diberikan benar dan menyetujui pemrosesan data untuk keperluan PPDB.</label>
            @error('consent')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="ppdb-form__actions">
            <a href="{{ route('ppdb.create') }}" class="btn-public-ghost"><i class="fas fa-pen" aria-hidden="true"></i> Edit Data</a>
            <button type="submit" class="btn-public-primary"><i class="fas fa-paper-plane" aria-hidden="true"></i> Kirim Pendaftaran</button>
        </div>
    </form>
@endsection
