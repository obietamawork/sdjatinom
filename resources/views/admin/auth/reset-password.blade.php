<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur Kata Sandi | Admin</title>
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
                        <h1 class="h4 fw-bold">Atur Kata Sandi Baru</h1>
                        <p class="text-muted small">Gunakan kata sandi unik yang tidak dipakai pada layanan lain.</p>
                    </div>

                    <form method="POST" action="{{ route('admin.password.update') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <div class="mb-3">
                            <label for="reset-account-email" class="form-label">Email admin</label>
                            <input id="reset-account-email" type="email" name="email" maxlength="255" required readonly autocomplete="email"
                                   value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="reset-password" class="form-label">Kata sandi baru</label>
                            <input id="reset-password" type="password" name="password" required autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror" aria-describedby="reset-password-help">
                            <div id="reset-password-help" class="form-text">Minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</div>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="reset-password-confirmation" class="form-label">Konfirmasi kata sandi baru</label>
                            <input id="reset-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
                        </div>
                        <button type="submit" class="btn w-100 text-white fw-medium" style="background-color: var(--color-primary);">Simpan Kata Sandi Baru</button>
                    </form>
                </div></div>
            </div>
        </div>
    </main>
</body>
</html>
