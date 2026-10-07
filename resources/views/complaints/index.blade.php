@extends('layouts.public')

@section('title', 'Kritik, Saran, dan Pengaduan')
@section('meta_description', 'Sampaikan kritik, saran, atau pengaduan kepada SD Negeri 1 Jatinom secara aman dan dapat dipilih anonim.')
@section('canonical', route('complaints.index'))

@section('content')
    <x-public.breadcrumb :links="[['label' => 'Kritik dan Pengaduan']]" />
    <x-public.page-header
        title="Kritik, Saran, dan Pengaduan"
        subtitle="Ruang resmi untuk menyampaikan masukan kepada SD Negeri 1 Jatinom"
        icon="fas fa-comment-dots"
    />

    <section class="complaint-intro" aria-labelledby="complaint-intro-title">
        <div>
            <span class="ppdb-kicker">Layanan Aspirasi Sekolah</span>
            <h2 id="complaint-intro-title">Setiap laporan ditinjau oleh administrator sekolah</h2>
            <p>Anda dapat mengirim secara anonim atau mencantumkan identitas. Jelaskan kejadian secara faktual agar sekolah dapat melakukan pemeriksaan dan tindak lanjut yang tepat.</p>
            <a href="{{ route('complaints.create') }}" class="btn-public-primary">
                <i class="fas fa-pen-to-square" aria-hidden="true"></i>
                Isi Formulir
            </a>
        </div>
        <aside class="complaint-privacy" aria-label="Perlindungan laporan">
            <i class="fas fa-shield-halved" aria-hidden="true"></i>
            <h3>Privasi dan integritas</h3>
            <p>Lampiran disimpan privat. Isi laporan asli tidak dapat diubah oleh admin; status dan tindak lanjut dicatat terpisah.</p>
        </aside>
    </section>

    <section class="public-tracking-card" aria-labelledby="complaint-tracking-card-title">
        <div>
            <span class="ppdb-kicker">Sudah mengirim laporan?</span>
            <h2 id="complaint-tracking-card-title">Lacak status pengaduan</h2>
            <p>Gunakan nomor tiket dan kode tracking privat untuk melihat status tanpa membuka isi laporan atau identitas pelapor.</p>
        </div>
        <a href="{{ route('complaints.tracking') }}" class="btn-public-ghost"><i class="fas fa-route" aria-hidden="true"></i> Lacak status pengaduan</a>
    </section>

    <section class="ppdb-steps" aria-labelledby="complaint-steps-title">
        <div class="content-header">
            <h2 id="complaint-steps-title">Cara Kerja</h2>
            <p>Simpan nomor tiket setelah laporan berhasil dikirim.</p>
        </div>
        <ol>
            <li><span>01</span><strong>Pilih identitas</strong><p>Kirim anonim atau cantumkan nama dan kontak.</p></li>
            <li><span>02</span><strong>Tulis laporan</strong><p>Pilih kategori dan jelaskan kronologi secara faktual.</p></li>
            <li><span>03</span><strong>Dapatkan tiket</strong><p>Sistem membuat nomor tiket unik setelah laporan diterima.</p></li>
            <li><span>04</span><strong>Ditindaklanjuti</strong><p>Admin memverifikasi, mengubah status, dan mencatat tindak lanjut.</p></li>
        </ol>
    </section>

    <section class="complaint-boundary" aria-labelledby="complaint-boundary-title">
        <h2 id="complaint-boundary-title">Gunakan layanan dengan bertanggung jawab</h2>
        <p>Hindari menyampaikan tuduhan sebagai fakta, data pribadi yang tidak diperlukan, atau informasi yang tidak berkaitan dengan layanan sekolah. Untuk keadaan darurat, hubungi layanan darurat atau pihak berwenang yang sesuai.</p>
    </section>
@endsection
