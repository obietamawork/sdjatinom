@extends('layouts.public')

@section('title', 'PPDB')
@section('meta_description', 'Informasi dan pendaftaran Penerimaan Peserta Didik Baru SD Negeri 1 Jatinom.')
@section('canonical', route('ppdb.index'))

@section('content')
    <x-public.breadcrumb :links="[['label' => 'PPDB']]" />
    <x-public.page-header
        title="Penerimaan Peserta Didik Baru"
        subtitle="Informasi resmi dan pendaftaran calon siswa SD Negeri 1 Jatinom"
        icon="fas fa-user-graduate"
    />

    @if ($period)
        <section class="ppdb-period" aria-labelledby="ppdb-period-title">
            <div class="ppdb-period__main">
                <span class="ppdb-kicker">Tahun Ajaran {{ $period->school_year }}</span>
                <h2 id="ppdb-period-title">{{ $period->name }}</h2>
                @if ($period->description)
                    <p>{!! nl2br(e($period->description)) !!}</p>
                @endif
                <dl class="ppdb-meta">
                    <div>
                        <dt>Pendaftaran dibuka</dt>
                        <dd>{{ $period->starts_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm') }} WIB</dd>
                    </div>
                    <div>
                        <dt>Pendaftaran ditutup</dt>
                        <dd>{{ $period->ends_at->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm') }} WIB</dd>
                    </div>
                    @if ($period->quota)
                        <div>
                            <dt>Kuota</dt>
                            <dd>{{ number_format($period->quota, 0, ',', '.') }} calon siswa</dd>
                        </div>
                    @endif
                </dl>
            </div>
            <aside class="ppdb-period__status" aria-label="Status periode PPDB">
                <span class="ppdb-status ppdb-status--{{ $period->isOpen() ? 'open' : 'closed' }}">
                    <i class="fas {{ $period->isOpen() ? 'fa-door-open' : 'fa-door-closed' }}" aria-hidden="true"></i>
                    {{ $period->timingLabel() }}
                </span>
                @if ($period->isOpen())
                    <a href="{{ route('ppdb.create') }}" class="btn-public-primary">
                        <i class="fas fa-pen-to-square" aria-hidden="true"></i>
                        Isi Formulir PPDB
                    </a>
                @else
                    <p>Pendaftaran belum dapat diisi. Silakan periksa kembali jadwal di atas.</p>
                @endif
            </aside>
        </section>

        <section class="ppdb-requirements" aria-labelledby="ppdb-requirements-title">
            <div>
                <span class="ppdb-kicker">Persiapan Dokumen</span>
                <h2 id="ppdb-requirements-title">Persyaratan Pendaftaran</h2>
            </div>
            <div class="ppdb-requirements__copy">{!! nl2br(e($period->requirements)) !!}</div>
        </section>
    @else
        <x-public.empty-state
            icon="fas fa-calendar-xmark"
            title="Belum ada periode PPDB aktif"
            message="Informasi jadwal pendaftaran akan diumumkan melalui halaman resmi sekolah."
        />
    @endif

    <section class="public-tracking-card" aria-labelledby="ppdb-tracking-card-title">
        <div>
            <span class="ppdb-kicker">Sudah mendaftar?</span>
            <h2 id="ppdb-tracking-card-title">Lacak status pendaftaran</h2>
            <p>Gunakan nomor pendaftaran dan kode tracking privat dari bukti pengiriman untuk melihat status terbaru.</p>
        </div>
        <a href="{{ route('ppdb.tracking') }}" class="btn-public-ghost"><i class="fas fa-route" aria-hidden="true"></i> Lacak status PPDB</a>
    </section>

    <section class="ppdb-steps" aria-labelledby="ppdb-steps-title">
        <div class="content-header">
            <h2 id="ppdb-steps-title">Alur Pendaftaran</h2>
            <p>Lengkapi setiap tahap secara berurutan. Data tidak akan dikirim sebelum Anda memberikan persetujuan.</p>
        </div>
        <ol>
            <li><span>01</span><strong>Isi formulir</strong><p>Masukkan data calon siswa dan orang tua/wali.</p></li>
            <li><span>02</span><strong>Unggah dokumen</strong><p>Lampirkan Kartu Keluarga dan Akta Kelahiran.</p></li>
            <li><span>03</span><strong>Tinjau data</strong><p>Periksa kembali seluruh informasi sebelum dikirim.</p></li>
            <li><span>04</span><strong>Kirim pendaftaran</strong><p>Berikan persetujuan dan simpan nomor pendaftaran.</p></li>
        </ol>
    </section>
@endsection
