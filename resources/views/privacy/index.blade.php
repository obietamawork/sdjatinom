@extends('layouts.public')

@section('title', 'Kebijakan Privasi')
@section('meta_description', 'Penjelasan pengelolaan data pada website SD Negeri 1 Jatinom.')
@section('canonical', route('privacy.index'))

@section('content')
    <x-public.breadcrumb :links="[['label' => 'Kebijakan Privasi']]" />
    <x-public.page-header
        title="Kebijakan Privasi"
        subtitle="Cara website mengelola data pengunjung, pendaftar PPDB, dan pelapor."
        icon="fas fa-shield-halved"
    />

    <article class="content-body public-prose mx-auto">
        <h2>Data yang diproses</h2>
        <p>Website memproses data yang diberikan melalui formulir PPDB, formulir kritik dan pengaduan, pelacakan status, serta sesi penggunaan layanan. Data teknis terbatas seperti alamat IP dan user agent dapat dicatat untuk keamanan, persetujuan, dan pencegahan penyalahgunaan.</p>

        <h2>Tujuan penggunaan</h2>
        <p>Data digunakan untuk menjalankan pendaftaran PPDB, menindaklanjuti laporan, menjaga keamanan layanan, mengirim pemberitahuan yang diminta, dan mengevaluasi kinerja fitur. Data tidak digunakan oleh AI untuk menentukan penerimaan siswa atau keputusan administratif.</p>

        <h2>Penyimpanan dan akses</h2>
        <p>Dokumen PPDB, lampiran pengaduan, dan dokumen unduhan privat disimpan di luar direktori publik. Akses administratif dibatasi pada akun admin sekolah. Kode pelacakan harus dijaga karena digunakan untuk membuka status pengajuan.</p>

        <h2>Penggunaan layanan AI</h2>
        <p>Fitur AI menerima konteks minimum yang diperlukan. Dokumen privat, kata sandi, kredensial, dan data identitas lengkap tidak dikirim ke model AI. Jawaban AI bersifat bantuan dan memiliki jalur layanan non-AI.</p>

        <h2>Email</h2>
        <p>Email pemberitahuan hanya dikirim ketika alamat email yang valid diberikan pada alur yang mendukungnya. Isi email dibatasi pada nomor referensi, status, kode pelacakan saat pengiriman awal, dan tautan pelacakan.</p>

        <h2>Retensi dan permintaan data</h2>
        <p>Lama penyimpanan mengikuti kebijakan yang ditetapkan sekolah dan kebutuhan administrasi yang berlaku. Untuk meminta koreksi atau informasi mengenai data, gunakan <a href="{{ route('contact.index') }}">halaman kontak resmi</a>. Durasi retensi akan dicantumkan setelah disahkan oleh sekolah.</p>

        <h2>Perubahan kebijakan</h2>
        <p>Kebijakan ini dapat diperbarui ketika proses layanan atau ketentuan sekolah berubah. Versi yang berlaku adalah versi yang ditampilkan pada halaman ini.</p>
    </article>
@endsection
