<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($loginSettings = app(\App\Services\Settings\SiteSettingService::class))
    <title>Masuk Admin | {{ $loginSettings->schoolShortName() }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh; background-color: var(--color-background);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        {{-- Header --}}
                        <div class="text-center mb-4">
                            <x-brand-logo alt="" class="admin-login__logo mx-auto mb-3" />
                            <h1 class="h4 fw-bold mb-1" style="color: var(--color-primary);">
                                {{ $loginSettings->schoolName() }}
                            </h1>
                            <p class="text-muted small mb-0">Masuk Admin</p>
                        </div>

                        {{-- Flash messages --}}
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show small" role="alert">
                                <i class="fas fa-check-circle me-1" aria-hidden="true"></i>
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                                <i class="fas fa-exclamation-circle me-1" aria-hidden="true"></i>
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                            </div>
                        @endif

                        {{-- Login form --}}
                        <form method="POST" action="{{ route('admin.login.store') }}">
                            @csrf

                            {{-- Email --}}
                            <div class="mb-3">
                                <label for="login-email" class="form-label small fw-medium">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text" id="email-icon">
                                        <i class="fas fa-envelope" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        id="login-email"
                                        type="email"
                                        name="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        value="{{ old('email') }}"
                                        autocomplete="email"
                                        autofocus
                                        required
                                        aria-describedby="email-icon"
                                    >
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            {{-- Password --}}
                            <div class="mb-3">
                                <label for="login-password" class="form-label small fw-medium">Kata Sandi</label>
                                <div class="input-group">
                                    <span class="input-group-text" id="password-icon">
                                        <i class="fas fa-lock" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        id="login-password"
                                        type="password"
                                        name="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        autocomplete="current-password"
                                        required
                                        aria-describedby="password-icon"
                                    >
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            {{-- Remember me --}}
                            <div class="mb-3 form-check">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    id="login-remember"
                                    name="remember"
                                    value="1"
                                >
                                <label class="form-check-label small" for="login-remember">Ingat saya</label>
                            </div>

                            {{-- Submit --}}
                            <button type="submit" class="btn w-100 text-white fw-medium" style="background-color: var(--color-primary);">
                                <i class="fas fa-sign-in-alt me-1" aria-hidden="true"></i>
                                Masuk
                            </button>
                            <div class="text-end mt-2">
                                <a href="{{ route('admin.password.request') }}" class="small">Lupa kata sandi?</a>
                            </div>
                        </form>

                        {{-- Back to website --}}
                        <div class="text-center mt-3">
                            <a href="{{ route('home') }}" class="small" style="color: var(--color-secondary);">
                                <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>
                                Kembali ke website
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
