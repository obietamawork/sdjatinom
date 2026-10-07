<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pulihkan dengan Kode | Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;background-color:var(--color-background)">
    <main class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card border-0 shadow-sm"><div class="card-body p-4">
                    <div class="text-center mb-4">
                        <x-brand-logo alt="" class="admin-login__logo mx-auto mb-3" />
                        <h1 class="h4 fw-bold">Pulihkan dengan Kode</h1>
                        <p class="text-muted small">Gunakan salah satu kode pemulihan yang dibuat di menu Profil Admin. Setiap kode hanya berlaku satu kali.</p>
                    </div>

                    <x-ui.flash-message />

                    <form method="POST" action="{{ route('admin.password.recovery.update') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="recovery-email" class="form-label">Email admin</label>
                            <input id="recovery-email" type="email" name="email" maxlength="255" required autofocus autocomplete="email"
                                   value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="recovery-code" class="form-label">Kode pemulihan</label>
                            <input id="recovery-code" type="text" name="recovery_code" maxlength="30" required autocomplete="off" autocapitalize="characters" spellcheck="false"
                                   placeholder="ABCDE-FGHJK" class="form-control text-uppercase @error('recovery_code') is-invalid @enderror">
                            @error('recovery_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="recovery-password" class="form-label">Kata sandi baru</label>
                            <input id="recovery-password" type="password" name="password" required autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror" aria-describedby="recovery-password-help">
                            <div id="recovery-password-help" class="form-text">Minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</div>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="recovery-password-confirmation" class="form-label">Konfirmasi kata sandi baru</label>
                            <input id="recovery-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
                        </div>
                        <button type="submit" class="btn w-100 text-white fw-medium" style="background-color: var(--color-primary);">Simpan Kata Sandi Baru</button>
                    </form>

                    <p class="text-center mt-3 mb-0 small">
                        <a href="{{ route('admin.password.request') }}">Pulihkan lewat email</a> ·
                        <a href="{{ route('admin.login') }}">Kembali ke halaman masuk</a>
                    </p>
                </div></div>
            </div>
        </div>
    </main>
</body>
</html>
