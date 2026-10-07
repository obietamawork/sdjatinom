<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pulihkan Akun | Admin</title>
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
                        <h1 class="h4 fw-bold">Pulihkan Akun Admin</h1>
                        <p class="text-muted small">Masukkan email akun admin aktif.</p>
                    </div>

                    <x-ui.flash-message />

                    <form method="POST" action="{{ route('admin.password.email') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="reset-email" class="form-label">Email admin</label>
                            <input id="reset-email" type="email" name="email" maxlength="255" required autofocus autocomplete="email"
                                   value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn w-100 text-white fw-medium" style="background-color: var(--color-primary);">Kirim Tautan Pemulihan</button>
                    </form>

                    <p class="text-center mt-3 mb-1 small">Email tidak sampai atau tidak bisa dibuka? <a href="{{ route('admin.password.recovery') }}">Pulihkan dengan kode pemulihan</a></p>
                    <p class="text-center mt-2 mb-0"><a href="{{ route('admin.login') }}">Kembali ke halaman masuk</a></p>
                </div></div>
            </div>
        </div>
    </main>
</body>
</html>
