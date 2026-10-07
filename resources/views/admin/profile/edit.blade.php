@extends('layouts.admin')

@section('title', 'Profil Admin')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Profil Admin</h1>
        <p class="text-muted mb-0">Perbarui identitas login dan kata sandi akun admin tunggal.</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="alert alert-info" role="note">
                <i class="fas fa-shield-halved me-1" aria-hidden="true"></i>
                Kata sandi saat ini selalu diperlukan. Kosongkan kata sandi baru jika hanya memperbarui nama atau email.
            </div>

            <form method="POST" action="{{ route('admin.profile.update') }}" novalidate>
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="admin-name" class="form-label">Nama admin</label>
                        <input id="admin-name" name="name" type="text" maxlength="255" required
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', auth()->user()->name) }}">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="admin-email" class="form-label">Email admin</label>
                        <input id="admin-email" name="email" type="email" maxlength="255" required autocomplete="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email', auth()->user()->email) }}">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="current-password" class="form-label">Kata sandi saat ini</label>
                        <input id="current-password" name="current_password" type="password" required autocomplete="current-password"
                               class="form-control @error('current_password') is-invalid @enderror">
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="new-password" class="form-label">Kata sandi baru <span class="text-muted">(opsional)</span></label>
                        <input id="new-password" name="password" type="password" autocomplete="new-password"
                               class="form-control @error('password') is-invalid @enderror"
                               aria-describedby="password-help">
                        <div id="password-help" class="form-text">Minimal 12 karakter, memakai huruf besar, huruf kecil, angka, dan simbol.</div>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="new-password-confirmation" class="form-label">Konfirmasi kata sandi baru</label>
                        <input id="new-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-control">
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1" aria-hidden="true"></i>
                        Simpan Profil
                    </button>
                </div>
            </form>
        </div>
    </div>

    @php
        $newRecoveryCodes = session('recovery_codes');
        $remainingCodes = count(auth()->user()->recovery_codes ?? []);
    @endphp

    <div class="card border-0 shadow-sm mt-4" id="kode-pemulihan">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-1"><i class="fas fa-life-ring me-1" aria-hidden="true"></i> Kode Pemulihan Akun</h2>
            <p class="text-muted">
                Jika lupa kata sandi dan email tidak bisa dipakai, Anda bisa masuk kembali lewat halaman
                <strong>Lupa kata sandi &rarr; Pulihkan dengan kode pemulihan</strong>. Setiap kode hanya berlaku satu kali.
            </p>

            @if (is_array($newRecoveryCodes) && $newRecoveryCodes !== [])
                <div class="alert alert-warning" role="alert">
                    <strong>Simpan kode ini sekarang.</strong> Kode hanya ditampilkan satu kali dan tidak bisa dilihat lagi.
                    Tulis atau cetak, lalu simpan di tempat aman (misalnya di lemari kantor kepala sekolah). Jangan difoto ke grup chat.
                </div>
                <ul class="list-unstyled row g-2 mb-3 font-monospace fs-5" aria-label="Kode pemulihan baru">
                    @foreach ($newRecoveryCodes as $code)
                        <li class="col-6 col-md-3"><span class="border rounded px-2 py-1 d-inline-block">{{ $code }}</span></li>
                    @endforeach
                </ul>
                <button type="button" class="btn btn-outline-secondary btn-sm mb-3" onclick="window.print()">
                    <i class="fas fa-print me-1" aria-hidden="true"></i> Cetak kode
                </button>
            @else
                <p class="mb-3">
                    @if ($remainingCodes > 0)
                        <span class="badge text-bg-success">{{ $remainingCodes }} kode tersisa</span>
                        @if (auth()->user()->recovery_codes_generated_at)
                            <small class="text-muted ms-2">Dibuat {{ auth()->user()->recovery_codes_generated_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }} WIB</small>
                        @endif
                    @else
                        <span class="badge text-bg-warning">Belum ada kode pemulihan</span>
                    @endif
                </p>
            @endif

            <form method="POST" action="{{ route('admin.profile.recovery-codes') }}" class="row g-2 align-items-end" novalidate>
                @csrf
                <div class="col-md-6">
                    <label for="recovery-current-password" class="form-label">Kata sandi saat ini</label>
                    <input id="recovery-current-password" name="current_password" type="password" required autocomplete="current-password"
                           class="form-control @error('current_password') is-invalid @enderror">
                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-key me-1" aria-hidden="true"></i>
                        {{ $remainingCodes > 0 ? 'Buat Ulang Kode Pemulihan' : 'Buat Kode Pemulihan' }}
                    </button>
                </div>
                @if ($remainingCodes > 0)
                    <div class="col-12 form-text">Membuat ulang akan menghapus semua kode lama.</div>
                @endif
            </form>
        </div>
    </div>
@endsection
