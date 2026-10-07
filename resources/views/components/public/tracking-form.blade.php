@props([
    'action',
    'numberName',
    'numberLabel',
    'numberPlaceholder',
    'title' => 'Lacak status',
    'description' => 'Masukkan nomor dan kode tracking yang diberikan setelah pengiriman.',
])

<section class="ppdb-form tracking-form" aria-labelledby="tracking-form-title">
    <div class="ppdb-form__section">
        <div class="ppdb-form__heading">
            <span aria-hidden="true"><i class="fas fa-magnifying-glass"></i></span>
            <div>
                <h2 id="tracking-form-title">{{ $title }}</h2>
                <p>{{ $description }}</p>
            </div>
        </div>

        <div class="tracking-form__notice">
            <i class="fas fa-shield-halved" aria-hidden="true"></i>
            <p>Nomor dan kode tracking harus digunakan bersama. Kode tracking tidak disimpan dalam bentuk asli oleh sistem.</p>
        </div>

        <form method="POST" action="{{ $action }}" novalidate>
            @csrf
            <div class="mb-3">
                <label for="{{ $numberName }}" class="form-label">{{ $numberLabel }} <span aria-label="wajib">*</span></label>
                <input
                    id="{{ $numberName }}"
                    name="{{ $numberName }}"
                    type="text"
                    value="{{ old($numberName) }}"
                    class="form-control @error($numberName) is-invalid @enderror"
                    placeholder="{{ $numberPlaceholder }}"
                    maxlength="40"
                    autocomplete="off"
                    required
                >
                @error($numberName)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="tracking_token" class="form-label">Kode tracking <span aria-label="wajib">*</span></label>
                <input
                    id="tracking_token"
                    name="tracking_token"
                    type="text"
                    class="form-control @error('tracking_token') is-invalid @enderror"
                    placeholder="Contoh: A1B2C3D4E5F6G7H8"
                    minlength="16"
                    maxlength="16"
                    pattern="[A-Za-z0-9]{16}"
                    autocapitalize="characters"
                    autocomplete="off"
                    required
                >
                @error('tracking_token')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Kode ini tercetak di halaman bukti setelah pengiriman berhasil.</div>
            </div>
            <button type="submit" class="btn-public-primary">
                <i class="fas fa-magnifying-glass me-1" aria-hidden="true"></i>
                Lihat status
            </button>
        </form>
    </div>
</section>
